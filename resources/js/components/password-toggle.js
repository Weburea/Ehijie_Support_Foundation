// Show or hide what is typed in a password box, on the admin sign-in screens.
// Without JavaScript the button stays hidden and the box works as usual.
export default (Alpine) => {
    Alpine.data('passwordToggle', () => ({
        shown: false,

        toggle() {
            this.shown = !this.shown;
            this.$refs.input.type = this.shown ? 'text' : 'password';
            this.$refs.input.focus();
        },

        get hidden() {
            return !this.shown;
        },

        get label() {
            return this.shown ? 'Hide password' : 'Show password';
        },

        get pressed() {
            return String(this.shown);
        },
    }));
};
