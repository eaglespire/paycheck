const STORAGE_KEY = 'flash';

/**
 * Keep a success message to show after the next page load.
 *
 * API calls don't touch the session, so a message that must survive a reload
 * is kept in sessionStorage instead.
 *
 * @param {string|null} message
 */
export function flash(message) {
    if (message) {
        sessionStorage.setItem(STORAGE_KEY, message);
    }
}

/**
 * Read the stored message once and forget it.
 *
 * @returns {string|null}
 */
export function takeFlash() {
    const message = sessionStorage.getItem(STORAGE_KEY);
    sessionStorage.removeItem(STORAGE_KEY);

    return message;
}

/**
 * Fill ":field" placeholders in a message from the submitted values.
 *
 * @param {string|null} message
 * @param {object} values
 * @returns {string|null}
 */
export function fillPlaceholders(message, values = {}) {
    return message?.replace(/:(\w+)/g, (placeholder, key) => values[key] ?? placeholder) ?? null;
}

/**
 * After a successful call, go to the redirect URL or reload the page.
 *
 * @param {string|null} redirect
 */
export function continueAfterSuccess(redirect) {
    if (redirect) {
        window.location.assign(redirect);
    } else {
        window.location.reload();
    }
}
