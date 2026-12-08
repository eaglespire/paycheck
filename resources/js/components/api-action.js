import { apiRequest } from '../api';
import { continueAfterSuccess, flash } from '../flash';

/**
 * Alpine component for a one-click API call, such as a "Remove" button.
 *
 * Usage:
 *   <div x-data="apiAction({ url, method: 'DELETE', confirm: true, flash: 'Removed.' })">
 *       <button @click="run()">Remove</button>
 *   </div>
 *
 * - With `confirm`, the first run() only sets `confirming`; the template shows
 *   a "Yes / Cancel" step and the second run() sends the request.
 * - On success the page reloads, or visits `redirect` if given. With
 *   `redirectFrom`, it visits the URL in that field of the response's data,
 *   such as a payment page.
 * - run() resolves to true on success, so callers can undo optimistic UI.
 */
export default function apiAction({ url, method = 'POST', confirm = false, redirect = null, redirectFrom = null, flash: message = null }) {
    return {
        confirming: false,
        busy: false,
        error: '',

        async run(body = null) {
            if (confirm && !this.confirming) {
                this.confirming = true;

                return false;
            }

            if (this.busy) {
                return false;
            }

            this.busy = true;
            this.error = '';

            try {
                const { ok, status, data } = await apiRequest(method, url, body);

                if (ok) {
                    flash(message);
                    continueAfterSuccess((redirectFrom && data?.data?.[redirectFrom]) || redirect);

                    // Stay busy while the next page loads, so a second click can't repeat the call.
                    return true;
                }

                this.error = status === 401 || status === 419
                    ? 'Your session has expired. Please refresh the page and log in again.'
                    : data?.message || 'Something went wrong. Please try again.';
            } catch {
                this.error = 'We could not reach the server. Check your connection and try again.';
            }

            this.busy = false;
            this.confirming = false;

            return false;
        },

        cancel() {
            this.confirming = false;
        },
    };
}
