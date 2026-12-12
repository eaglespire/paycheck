import { apiRequest } from '../api';
import { continueAfterSuccess, fillPlaceholders, flash } from '../flash';

/**
 * Alpine component for a form that submits to our JSON API.
 *
 * Usage:
 *   <form x-data="apiForm({ url, method: 'POST', fields: {...}, redirect: '/b/__ID__' })" @submit.prevent="submit">
 *
 * - Validation errors (422) are shown next to each field via `errors.<field>`.
 * - On success, `redirect` is visited with `__ID__` replaced by the new record's id,
 *   or the page reloads when there is no redirect.
 * - `flash` is shown after the next page load; ":field" placeholders are filled
 *   from the submitted values, e.g. 'Invitation sent to :email.' The server can
 *   replace it by returning `meta.flash`.
 * - A field holding a File (from a file input) sends the form as an upload.
 */
export default function apiForm({ url, method = 'POST', fields = {}, redirect = null, flash: message = null }) {
    return {
        form: { ...fields },
        errors: {},
        message: '',
        submitting: false,

        hasError(field) {
            return Boolean(this.errors[field]);
        },

        body() {
            if (!Object.values(this.form).some((value) => value instanceof File)) {
                return this.form;
            }

            const body = new FormData();
            Object.entries(this.form).forEach(([field, value]) => value !== null && body.append(field, value));

            return body;
        },

        async submit() {
            if (this.submitting) {
                return;
            }

            this.submitting = true;
            this.errors = {};
            this.message = '';

            try {
                const { ok, status, data } = await apiRequest(method, url, this.body());

                if (ok) {
                    flash(data?.meta?.flash ?? fillPlaceholders(message, this.form));
                    continueAfterSuccess(redirect?.replace('__ID__', data?.data?.id ?? ''));

                    // Stay disabled while the next page loads, so a second click can't resubmit.
                    return;
                }

                if (status === 422) {
                    this.errors = Object.fromEntries(
                        Object.entries(data?.errors ?? {}).map(([field, messages]) => [field, messages[0]]),
                    );
                } else if (status === 401 || status === 419) {
                    this.message = 'Your session has expired. Please refresh the page and log in again.';
                } else {
                    this.message = data?.message || 'Something went wrong. Please try again.';
                }
            } catch {
                this.message = 'We could not reach the server. Check your connection and try again.';
            }

            this.submitting = false;
        },
    };
}
