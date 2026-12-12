import { apiRequest } from '../api';

/**
 * Alpine component that waits for statements to finish reading, then reloads
 * the page to show the results.
 *
 * Usage:
 *   <div x-data="statementWatcher({ urls: ['/api/v1/businesses/…/statements/…'] })"></div>
 *
 * Checks every few seconds and stops after 15 minutes, when the reading job
 * has either finished or given up.
 */
export default function statementWatcher({ urls = [], every = 4000 }) {
    return {
        timer: null,
        startedAt: Date.now(),

        init() {
            if (urls.length > 0) {
                this.timer = setInterval(() => this.check(), every);
            }
        },

        destroy() {
            clearInterval(this.timer);
        },

        async check() {
            if (Date.now() - this.startedAt > 15 * 60 * 1000) {
                clearInterval(this.timer);

                return;
            }

            try {
                const replies = await Promise.all(urls.map((url) => apiRequest('GET', url)));
                const finished = replies.some(({ ok, data }) => !ok || !['pending', 'processing'].includes(data?.data?.status));

                if (finished) {
                    clearInterval(this.timer);
                    window.location.reload();
                }
            } catch {
                // Offline for a moment: try again on the next tick.
            }
        },
    };
}
