// The admin side menu on phones: slides in over the page. On desktop it is
// always shown. Without JavaScript the Menu link opens it through #admin-nav.
export default (Alpine) => {
    Alpine.data('adminNav', () => ({
        open: false,

        // When the menu is taller than the window, scroll it so the current page shows.
        init() {
            const list = this.$el.querySelector('.adm-nav-scroll');
            const current = list?.querySelector('[aria-current="page"]');
            if (list && current) {
                const top = current.offsetTop - list.offsetTop;
                if (top + current.offsetHeight > list.scrollTop + list.clientHeight) {
                    list.scrollTop = top - list.clientHeight / 2 + current.offsetHeight / 2;
                }
            }
        },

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
