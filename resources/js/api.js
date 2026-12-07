/**
 * Call our own API from the browser.
 *
 * Authentication uses the normal login session cookie (Sanctum's stateful
 * mode), so every request carries the CSRF token from the page's meta tag.
 *
 * @param {string} method
 * @param {string} url
 * @param {object|null} body
 * @returns {Promise<{ok: boolean, status: number, data: any}>}
 */
export async function apiRequest(method, url, body = null) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: body === null ? undefined : JSON.stringify(body),
    });

    const data = response.status === 204 ? null : await response.json().catch(() => null);

    return { ok: response.ok, status: response.status, data };
}
