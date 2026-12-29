// Shrinks the header once the page is scrolled. Without JavaScript it stays full size.
export default (Alpine) => {
    Alpine.data('siteHeader', () => ({
        scrolled: false,

        init() {
            const update = () => {
                this.scrolled = window.scrollY > 24;
            };
            update();
            window.addEventListener('scroll', update, { passive: true });
        },

        root: {
            [':data-scrolled']() {
                return this.scrolled ? '' : null;
            },
        },
    }));
};
