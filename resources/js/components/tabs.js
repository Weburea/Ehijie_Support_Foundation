// Tabs, such as Upcoming and Past events. Without JavaScript the tab buttons stay
// hidden (x-cloak) and every panel shows in turn, each with its own heading.
//
// <div x-data="tabs" data-initial="upcoming">
//   <div role="tablist" x-cloak>
//     <button type="button" role="tab" data-tab="upcoming" x-bind="tab">Upcoming</button>
//   </div>
//   <section role="tabpanel" data-panel="upcoming" x-bind="panel">...</section>
// </div>
export default (Alpine) => {
    Alpine.data('tabs', () => ({
        active: '',

        init() {
            const first = this.$el.querySelector('[data-tab]');
            this.active = this.$el.dataset.initial || first?.dataset.tab || '';
        },

        move(step) {
            const tabs = [...this.$root.querySelectorAll('[data-tab]')];
            const index = tabs.findIndex((tab) => tab.dataset.tab === this.active);
            const next = tabs[(index + step + tabs.length) % tabs.length];
            this.active = next.dataset.tab;
            next.focus();
        },

        tab: {
            ['@click']() {
                this.active = this.$el.dataset.tab;
            },
            ['@keydown.right.prevent']() {
                this.move(1);
            },
            ['@keydown.left.prevent']() {
                this.move(-1);
            },
            [':id']() {
                return 'tab-' + this.$el.dataset.tab;
            },
            [':aria-selected']() {
                return this.active === this.$el.dataset.tab ? 'true' : 'false';
            },
            [':aria-controls']() {
                return 'panel-' + this.$el.dataset.tab;
            },
            [':tabindex']() {
                return this.active === this.$el.dataset.tab ? '0' : '-1';
            },
        },

        panel: {
            ['x-show']() {
                return this.active === this.$el.dataset.panel;
            },
            [':id']() {
                return 'panel-' + this.$el.dataset.panel;
            },
            [':aria-labelledby']() {
                return 'tab-' + this.$el.dataset.panel;
            },
        },
    }));
};
