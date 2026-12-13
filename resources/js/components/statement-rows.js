import { apiRequest } from '../api';
import { continueAfterSuccess, flash } from '../flash';

const KINDS = ['income', 'expense', 'transfer', 'financing'];

const naira = new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN' });

/**
 * Pick the singular or plural form of a "one|many" message and fill in :count.
 */
function choose(message, count) {
    const [one, many] = message.split('|');

    return (count === 1 || many === undefined ? one : many).replace(':count', count);
}

/**
 * Alpine component for a statement's rows: categorising them one at a time
 * or in bulk, offering to remember a rule for rows like the one just
 * categorised, accepting or asking for the AI's suggested categories, and
 * correcting, adding or deleting rows, and confirming or undoing transfers
 * between the business's own accounts. It also searches the rows, groups
 * them by day, and totals money in and out by category.
 *
 * Categorising updates the row in place. Anything that changes several rows
 * or the balances reloads the page, so the balance check shown is the server's.
 *
 * @param {object} options
 * @param {Array} options.rows        The rows on this page, as the page renders them.
 * @param {Array} options.categories  The business's active categories: { id, name, kind }.
 * @param {object} options.kindLabels Kind => label, for the category groups.
 * @param {object} options.urls       category, categorise, rules, update, destroy, transfer (with __ID__),
 *                                    store, suggest, acceptSuggestions.
 * @param {object} options.text       Messages shown after a reload.
 * @param {number} options.categorised How many of the statement's rows have a category.
 */
export default function statementRows({ rows, categories, kindLabels, urls, text, categorised }) {
    return {
        rows,
        filter: 'all',
        search: '',
        picker: null,
        pickerQuery: '',
        selected: [],
        bulkCategory: '',
        similar: null,
        categorised,
        busy: false,
        suggesting: false,
        notice: '',

        editing: false,
        form: {},
        errors: {},
        message: '',
        confirmingDelete: false,
        highlighted: null,

        /**
         * Arriving from the other half of a transfer (#row-<id>), scroll to
         * that row and pick it out for a moment.
         */
        init() {
            const id = window.location.hash.replace('#row-', '');

            if (id && this.rows.some((row) => row.id === id)) {
                this.highlighted = id;
                this.$nextTick(() => document.getElementById(`row-${id}`)?.scrollIntoView({ block: 'center' }));
                setTimeout(() => (this.highlighted = null), 2500);
            }
        },

        /**
         * The category groups that fit money moving this way.
         */
        groupsFor(direction) {
            return KINDS
                .filter((kind) => kind === 'transfer' || kind === 'financing' || (direction === 'credit' ? kind === 'income' : kind === 'expense'))
                .map((kind) => ({ kind, label: kindLabels[kind], categories: categories.filter((category) => category.kind === kind) }))
                .filter((group) => group.categories.length > 0);
        },

        categoryName(id) {
            return categories.find((category) => category.id === id)?.name ?? '';
        },

        matches(row, filter) {
            return {
                all: true,
                uncategorised: !row.category,
                suggested: !row.category && Boolean(row.suggested),
                flagged: row.flagged,
                in: row.direction === 'credit',
                out: row.direction === 'debit',
            }[filter];
        },

        isVisible(row) {
            return this.matches(row, this.filter) && this.matchesSearch(row);
        },

        matchesSearch(row) {
            const query = this.search.trim().toLowerCase();

            return query === '' || [row.narration, row.reference ?? '', row.amountLabel, row.amount, this.categoryName(row.category)]
                .some((value) => String(value).toLowerCase().includes(query));
        },

        /**
         * The rows shown, grouped by day, in statement order.
         */
        get days() {
            const days = [];

            this.rows.filter((row) => this.isVisible(row)).forEach((row) => {
                const last = days[days.length - 1];

                if (last?.date === row.date) {
                    last.rows.push(row);
                } else {
                    days.push({ date: row.date, label: row.dayLabel, rows: [row] });
                }
            });

            return days;
        },

        /**
         * Money moving one way, totalled by category: the biggest four, then
         * everything else together. Rows with no category are counted apart.
         */
        breakdown(direction) {
            const rows = this.rows.filter((row) => row.direction === direction);
            const total = rows.reduce((sum, row) => sum + row.amountKobo, 0);
            const totals = new Map();

            rows.forEach((row) => {
                const name = row.category ? this.categoryName(row.category) : '';
                totals.set(name, (totals.get(name) ?? 0) + row.amountKobo);
            });

            const categorised = [...totals].filter(([name]) => name !== '').sort((a, b) => b[1] - a[1]);
            const items = categorised.slice(0, 4).map(([name, kobo]) => ({ name, kobo, kind: 'category' }));
            const rest = categorised.slice(4).reduce((sum, [, kobo]) => sum + kobo, 0);

            if (rest > 0) {
                items.push({ name: text.everythingElse, kobo: rest, kind: 'rest' });
            }

            if (totals.has('')) {
                items.push({ name: text.uncategorised, kobo: totals.get(''), kind: 'uncategorised' });
            }

            return items.map((item) => ({ ...item, label: naira.format(item.kobo / 100), share: total > 0 ? item.kobo / total : 0 }));
        },

        /**
         * Open the category picker under the clicked pill.
         */
        openPicker(row, anchor) {
            const reopening = this.picker?.row === row;
            this.picker = null;
            this.pickerQuery = '';

            if (!reopening) {
                this.$nextTick(() => (this.picker = { row, anchor }));
            }
        },

        get pickerGroups() {
            if (!this.picker) {
                return [];
            }

            const query = this.pickerQuery.trim().toLowerCase();

            return this.groupsFor(this.picker.row.direction)
                .map((group) => ({ ...group, categories: group.categories.filter((category) => category.name.toLowerCase().includes(query)) }))
                .filter((group) => group.categories.length > 0);
        },

        async pick(categoryId) {
            const row = this.picker.row;
            this.picker = null;

            if ((categoryId || null) !== row.category) {
                await this.setCategory(row, categoryId);
            }
        },

        pickFirst() {
            const first = this.pickerGroups[0]?.categories[0];

            if (first) {
                this.pick(first.id);
            }
        },

        count(filter) {
            return this.rows.filter((row) => this.matches(row, filter)).length;
        },

        hasError(field) {
            return Boolean(this.errors[field]);
        },

        /**
         * File one row under a category, then offer to do the same for rows like it.
         */
        async setCategory(row, categoryId) {
            const previous = row.category;
            const previousSuggestion = row.suggested;
            row.category = categoryId || null;
            row.categorySource = categoryId ? 'manual' : null;
            row.suggested = null;
            this.notice = '';

            const { ok, data } = await this.request('PUT', urls.category.replace('__ID__', row.id), { category: categoryId || null });

            if (!ok) {
                row.category = previous;
                row.suggested = previousSuggestion;
                this.notice = data?.errors?.category?.[0] ?? data?.message ?? text.failed;

                return;
            }

            this.categorised += (previous ? 0 : 1) - (categoryId ? 0 : 1);
            row.transfer = null;
            this.similar = data?.meta?.similar
                ? { ...data.meta.similar, category: categoryId, categoryName: this.categoryName(categoryId) }
                : null;
        },

        /**
         * Whether some uncategorised rows have no suggestion yet.
         */
        get canAskForSuggestions() {
            return this.rows.some((row) => !row.category && !row.suggested);
        },

        /**
         * Ask the AI to suggest categories for the uncategorised rows. It takes
         * a few seconds, so the button shows it's working.
         */
        async suggest() {
            this.suggesting = true;
            const { ok, data } = await this.request('POST', urls.suggest);

            if (ok) {
                const count = data?.data?.suggested ?? 0;
                this.reload(count > 0 ? choose(text.suggested, count) : text.noSuggestions);
            } else {
                this.suggesting = false;
                this.notice = data?.message ?? text.failed;
            }
        },

        /**
         * File every row with a suggestion under its suggested category.
         */
        async acceptSuggestions() {
            const { ok, data } = await this.request('POST', urls.acceptSuggestions);

            if (ok) {
                this.reload(choose(text.accepted, data?.data?.categorised ?? 0));
            } else {
                this.notice = data?.message ?? text.failed;
            }
        },

        /**
         * Remember a rule for rows like the one just categorised, and file them.
         */
        async applySimilar() {
            const { phrase, direction, category } = this.similar;
            const { ok, data } = await this.request('POST', urls.rules, { phrase, direction, category });

            if (ok) {
                this.reload(choose(text.ruleSaved, data?.meta?.applied ?? 0));
            } else {
                this.notice = data?.message ?? text.failed;
                this.similar = null;
            }
        },

        /**
         * Confirm that a row and another are the two halves of money moved
         * between the business's own accounts.
         */
        async confirmTransfer(row, otherId) {
            const { ok, data } = await this.request('POST', urls.transfer.replace('__ID__', row.id), { transaction: otherId });

            if (ok) {
                this.reload(text.transferConfirmed);
            } else {
                this.notice = data?.errors?.transaction?.[0] ?? data?.message ?? text.failed;
            }
        },

        /**
         * Say a pair isn't money moved between the business's own accounts.
         */
        async removeTransfer(row) {
            const { ok, data } = await this.request('DELETE', urls.transfer.replace('__ID__', row.id));

            if (ok) {
                this.reload(text.transferRemoved);
            } else {
                this.notice = data?.message ?? text.failed;
            }
        },

        toggle(row) {
            this.selected = this.selected.includes(row.id)
                ? this.selected.filter((id) => id !== row.id)
                : [...this.selected, row.id];
        },

        get visibleIds() {
            return this.rows.filter((row) => this.isVisible(row)).map((row) => row.id);
        },

        get allVisibleSelected() {
            return this.visibleIds.length > 0 && this.visibleIds.every((id) => this.selected.includes(id));
        },

        toggleAll() {
            this.selected = this.allVisibleSelected ? [] : this.visibleIds;
        },

        /**
         * The groups that fit every selected row.
         */
        get bulkGroups() {
            const directions = new Set(this.rows.filter((row) => this.selected.includes(row.id)).map((row) => row.direction));

            if (directions.size === 1) {
                return this.groupsFor([...directions][0]);
            }

            return this.groupsFor('both').filter((group) => group.kind === 'transfer' || group.kind === 'financing');
        },

        async categoriseSelected() {
            if (!this.bulkCategory) {
                return;
            }

            const { ok, data } = await this.request('POST', urls.categorise, { transactions: this.selected, category: this.bulkCategory });

            if (ok) {
                this.reload(choose(text.categorised, data?.data?.categorised ?? this.selected.length).replace(':category', this.categoryName(this.bulkCategory)));
            } else {
                this.notice = data?.errors?.category?.[0] ?? data?.errors?.transactions?.[0] ?? data?.message ?? text.failed;
            }
        },

        /**
         * Open the dialog to correct a row, or to add one when no row is given.
         */
        edit(row = null) {
            this.form = row
                ? { id: row.id, date: row.date, narration: row.narration, reference: row.reference ?? '', direction: row.direction, amount: row.amount, balance: row.balance ?? '' }
                : { id: null, date: '', narration: '', reference: '', direction: 'debit', amount: '', balance: '' };
            this.errors = {};
            this.message = '';
            this.confirmingDelete = false;
            this.editing = true;
        },

        async save() {
            const { id, ...details } = this.form;
            const { ok, status, data } = id
                ? await this.request('PATCH', urls.update.replace('__ID__', id), details)
                : await this.request('POST', urls.store, details);

            if (ok) {
                this.reload(id ? text.corrected : text.added);
            } else if (status === 422) {
                this.errors = Object.fromEntries(Object.entries(data?.errors ?? {}).map(([field, messages]) => [field, messages[0]]));
            } else {
                this.message = data?.message ?? text.failed;
            }
        },

        async destroy() {
            if (!this.confirmingDelete) {
                this.confirmingDelete = true;

                return;
            }

            const { ok, data } = await this.request('DELETE', urls.destroy.replace('__ID__', this.form.id));

            if (ok) {
                this.reload(text.deleted);
            } else {
                this.message = data?.message ?? text.failed;
                this.confirmingDelete = false;
            }
        },

        async request(method, url, body = null) {
            this.busy = true;

            try {
                return await apiRequest(method, url, body);
            } catch {
                return { ok: false, status: 0, data: { message: text.offline } };
            } finally {
                this.busy = false;
            }
        },

        reload(message) {
            this.busy = true;
            flash(message);
            continueAfterSuccess(null);
        },
    };
}
