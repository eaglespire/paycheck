const STORAGE_KEY = 'theme';
const darkQuery = window.matchMedia('(prefers-color-scheme: dark)');

/**
 * The chosen colour scheme: 'light', 'dark' or 'system' (follow the device).
 * Kept per browser in localStorage. The inline script in the document's
 * <head> applies it before the page paints; this keeps it applied when the
 * choice or the device's setting changes.
 *
 * @returns {'light'|'dark'|'system'}
 */
export function currentTheme() {
    const theme = localStorage.getItem(STORAGE_KEY);

    return theme === 'light' || theme === 'dark' ? theme : 'system';
}

export function applyTheme(theme = currentTheme()) {
    const dark = theme === 'dark' || (theme === 'system' && darkQuery.matches);
    document.documentElement.classList.toggle('dark', dark);
}

darkQuery.addEventListener('change', () => applyTheme());

/**
 * Alpine component for the Light / Dark / System switch.
 */
export function themeSwitcher() {
    return {
        theme: currentTheme(),

        choose(theme) {
            this.theme = theme;

            if (theme === 'system') {
                localStorage.removeItem(STORAGE_KEY);
            } else {
                localStorage.setItem(STORAGE_KEY, theme);
            }

            applyTheme(theme);
        },
    };
}
