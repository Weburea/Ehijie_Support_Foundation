// The admin side menu on phones: slides in over the page. On desktop it is
// always shown. Without JavaScript the Menu link opens it through #admin-nav.
export default (Alpine) => {
    Alpine.data('adminNav', () => ({
        open: false,

        show() {
            this.open = true;
            document.documentElement.toggleAttribute('data-menu-open', true);
        },

        hide() {
            this.open = false;
            document.documentElement.toggleAttribute('data-menu-open', false);
            if (window.location.hash === '#admin-nav') {
                history.replaceState(null, '', window.location.pathname + window.location.search);
            }
        },

        opener: {
            ['@click.prevent']() {
                this.show();
            },
        },

        closer: {
            ['@click.prevent']() {
                this.hide();
            },
        },

        drawer: {
            [':data-open']() {
                return this.open ? '' : null;
            },
            ['@keydown.escape.window']() {
                this.hide();
            },
        },
    }));
};
