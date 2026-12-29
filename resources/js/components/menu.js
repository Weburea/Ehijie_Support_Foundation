// Full-screen menu on phones and tablets. Without JavaScript, the Menu link
// opens it through #site-menu and CSS :target, and Close links back to the page.
export default (Alpine) => {
    Alpine.store('menu', {
        open: false,
        trigger: null,
    });

    Alpine.data('menuToggle', () => ({
        trigger: {
            ['@click.prevent']() {
                const menu = Alpine.store('menu');
                menu.trigger = this.$el;
                menu.open = true;
            },
            [':aria-expanded']() {
                return Alpine.store('menu').open ? 'true' : 'false';
            },
            [':role']() {
                return 'button';
            },
        },
    }));

    Alpine.data('siteMenu', () => ({
        init() {
            Alpine.effect(() => {
                const open = Alpine.store('menu').open;
                document.documentElement.toggleAttribute('data-menu-open', open);
                if (open) {
                    this.$nextTick(() => this.$el.querySelector('nav a')?.focus());
                }
            });

            // Close if the screen grows to the size that shows the full menu.
            window.matchMedia('(min-width: 64rem)').addEventListener('change', (event) => {
                if (event.matches) {
                    this.close();
                }
            });
        },

        close() {
            const menu = Alpine.store('menu');
            menu.open = false;

            if (window.location.hash === '#site-menu') {
                history.replaceState(null, '', window.location.pathname + window.location.search);
            }

            menu.trigger?.focus();
        },

        root: {
            [':data-open']() {
                return Alpine.store('menu').open ? '' : null;
            },
            ['@keydown.escape.window']() {
                if (Alpine.store('menu').open) {
                    this.close();
                }
            },
        },

        closer: {
            ['@click.prevent']() {
                this.close();
            },
            [':role']() {
                return 'button';
            },
        },
    }));
};
