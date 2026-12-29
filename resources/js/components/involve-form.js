// The Get involved form. Choosing volunteer, partner or give shows only the
// questions for that choice. Without JavaScript every group shows, each with
// its own heading, and the server checks only the chosen one.
export default (Alpine) => {
    Alpine.data('involveForm', () => ({
        type: '',

        init() {
            const checked = this.$el.querySelector('input[name="type"]:checked');
            this.type = checked ? checked.value : (this.$el.dataset.initial || '');
        },

        get chosen() {
            return this.type !== '';
        },

        get notChosen() {
            return this.type === '';
        },

        choice: {
            ['@change']() {
                this.type = this.$el.value;
            },
        },

        section: {
            ['x-show']() {
                return this.type === this.$el.dataset.section;
            },
        },
    }));
};
