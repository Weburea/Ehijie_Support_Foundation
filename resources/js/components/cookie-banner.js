// The cookie banner: "Choose" opens the cookie groups inside the banner.
// Without JavaScript, the link opens them on the Cookie Policy page instead.
export default (Alpine) => {
    Alpine.data('cookieBanner', () => ({
        choosing: false,

        chooser: {
            ['@click.prevent']() {
                this.choosing = !this.choosing;
            },
            [':aria-expanded']() {
                return this.choosing ? 'true' : 'false';
            },
        },

        panel: {
            [':hidden']() {
                return !this.choosing;
            },
        },
    }));
};
