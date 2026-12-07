import { takeFlash } from '../flash';

/**
 * Alpine component that shows a success message: one stored by flash()
 * before a reload, or one the server flashed to the session.
 *
 * @param {string|null} serverMessage
 */
export default function flashToast(serverMessage = null) {
    return {
        message: null,
        visible: false,

        init() {
            this.message = takeFlash() ?? serverMessage;

            if (this.message) {
                this.$nextTick(() => (this.visible = true));
                setTimeout(() => this.dismiss(), 5000);
            }
        },

        dismiss() {
            this.visible = false;
        },
    };
}
