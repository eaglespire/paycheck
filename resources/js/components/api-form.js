import { apiRequest } from '../api';

/**
 * Alpine component for a form that submits to our JSON API.
 *
 * Usage:
 *   <form x-data="apiForm({ url, method: 'POST', fields: {...}, redirect: '/b/__ID__' })" @submit.prevent="submit">
 *
 * - Validation errors (422) are shown next to each field via `errors.<field>`.
 * - On success, `redirect` is visited with `__ID__` replaced by the new record's id.
 */
export default function apiForm({ url, method = 'POST', fields = {}, redirect = null }) {
    return {
        form: { ...fields },
        errors: {},
        message: '',
        submitting: false,

        hasError(field) {
            return Boolean(this.errors[field]);
        },

        async submit() {
            if (this.submitting) {
                return;
            }

            this.submitting = true;
            this.errors = {};
            this.message = '';

            try {
                const { ok, status, data } = await apiRequest(method, url, this.form);

                if (ok) {
                    if (redirect) {
                        window.location.assign(redirect.replace('__ID__', data?.data?.id ?? ''));
                    }

                    return;
                }

                if (status === 422) {
                    this.errors = Object.fromEntries(
                        Object.entries(data?.errors ?? {}).map(([field, messages]) => [field, messages[0]]),
                    );
                    this.message = '';

                    return;
                }

                if (status === 401 || status === 419) {
                    this.message = 'Your session has expired. Please refresh the page and log in again.';

                    return;
                }

                this.message = data?.message || 'Something went wrong. Please try again.';
            } catch {
                this.message = 'We could not reach the server. Check your connection and try again.';
            } finally {
                this.submitting = false;
            }
        },
    };
}
