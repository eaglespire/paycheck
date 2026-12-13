import { apiRequest } from '../api';
import { continueAfterSuccess, flash } from '../flash';

const KINDS = ['income', 'expense', 'transfer', 'financing'];

/**
 * Alpine component for a statement's rows: categorising them one at a time
 * or in bulk, offering to remember a rule for rows like the one just
 * categorised, and correcting, adding or deleting rows.
 *
 * Categorising updates the row in place. Anything that changes several rows
 * or the balances reloads the page, so the balance check shown is the server's.
 *
 * @param {object} options
 * @param {Array} options.rows        The rows on this page, as the page renders them.
 * @param {Array} options.categories  The business's active categories: { id, name, kind }.
 * @param {object} options.kindLabels Kind => label, for the category groups.
 * @param {object} options.urls       category, categorise, rules, update, destroy (with __ID__), store.
 * @param {object} options.text       Messages shown after a reload.
 * @param {number} options.categorised How many of the statement's rows have a category.
 */
export default function statementRows({ rows, categories, kindLabels, urls, text, categorised }) {
    return {
        rows,
        filter: 'all',
        selected: [],
        bulkCategory: '',
        similar: null,
        categorised,
        busy: false,
        notice: '',

        editing: false,
        form: {},
        errors: {},
        message: '',
        confirmingDelete: false,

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
                flagged: row.flagged,
                in: row.direction === 'credit',
                out: row.direction === 'debit',
            }[filter];
        },

        isVisible(row) {
            return this.matches(row, this.filter);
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
            row.category = categoryId || null;
            row.categorySource = categoryId ? 'manual' : null;
            this.notice = '';

            const { ok, data } = await this.request('PUT', urls.category.replace('__ID__', row.id), { category: categoryId || null });

            if (!ok) {
                row.category = previous;
                this.notice = data?.errors?.category?.[0] ?? data?.message ?? text.failed;

                return;
            }

            this.categorised += (previous ? 0 : 1) - (categoryId ? 0 : 1);
            this.similar = data?.meta?.similar
                ? { ...data.meta.similar, category: categoryId, categoryName: this.categoryName(categoryId) }
                : null;
        },

        /**
         * Remember a rule for rows like the one just categorised, and file them.
         */
        async applySimilar() {
            const { phrase, direction, category } = this.similar;
            const { ok, data } = await this.request('POST', urls.rules, { phrase, direction, category });

            if (ok) {
                this.reload(text.ruleSaved.replace(':count', data?.meta?.applied ?? 0));
            } else {
                this.notice = data?.message ?? text.failed;
                this.similar = null;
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
                this.reload(text.categorised.replace(':count', data?.data?.categorised ?? this.selected.length).replace(':category', this.categoryName(this.bulkCategory)));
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
