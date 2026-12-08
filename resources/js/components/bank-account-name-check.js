import { apiRequest } from '../api';

/**
 * Alpine component that asks the bank whose name is on an account, as soon as
 * a bank is chosen and 10 digits are typed. Nest it inside an apiForm whose
 * `form` has `bank`, `account_number` and `account_name`.
 *
 * Usage:
 *   <div x-data="bankAccountNameCheck({ url })">...</div>
 *
 * - `check` holds the server's answer: { status, account_name, message }.
 *   status is "verified", "not_found", "skipped" or "unavailable".
 * - A confirmed name fills in the account name, unless the user has typed their own.
 */
export default function bankAccountNameCheck({ url }) {
    return {
        check: null,
        checking: false,
        nameEdited: false,
        lookedUp: '',

        init() {
            this.$watch('form.bank', () => this.lookUp());
            this.$watch('form.account_number', () => this.lookUp());
        },

        async lookUp() {
            const accountNumber = String(this.form.account_number ?? '').replace(/[\s-]+/g, '');
            const key = `${this.form.bank}|${accountNumber}`;

            if (!this.form.bank || !/^\d{10}$/.test(accountNumber)) {
                this.lookedUp = '';
                this.check = null;
                this.checking = false;

                return;
            }

            if (key === this.lookedUp) {
                return;
            }

            this.lookedUp = key;
            this.check = null;
            this.checking = true;

            let check;

            try {
                const { ok, status, data } = await apiRequest('POST', url, { bank: this.form.bank, account_number: accountNumber });

                if (ok) {
                    check = data.data;
                } else if (status === 429) {
                    check = { status: 'unavailable', account_name: null, message: 'You’ve checked a lot of numbers. Wait a minute, or add the account anyway.' };
                } else if (status === 422) {
                    check = null;
                } else {
                    check = { status: 'unavailable', account_name: null, message: 'We couldn’t check the name right now. You can still add the account.' };
                }
            } catch {
                check = { status: 'unavailable', account_name: null, message: 'We couldn’t check the name right now. You can still add the account.' };
            }

            // The bank or number changed while we waited, so this answer is stale.
            if (key !== this.lookedUp) {
                return;
            }

            this.check = check;
            this.checking = false;

            if (check?.status === 'verified' && !this.nameEdited) {
                this.form.account_name = check.account_name;
                delete this.errors.account_name;
            }
        },
    };
}
