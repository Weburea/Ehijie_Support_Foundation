// Photo viewer. Each photo is a normal link to the large image, so without
// JavaScript it simply opens the image. With JavaScript it opens in a <dialog>.
//
// <div x-data="lightbox">
//   <a href="large.webp" data-lightbox-item x-bind="item"><img src="small.webp" alt="..."></a>
//   <dialog x-ref="dialog" x-bind="dialog" class="lightbox">...</dialog>
// </div>
export default (Alpine) => {
    Alpine.data('lightbox', () => ({
        items: [],
        index: 0,

        init() {
            this.items = [...this.$el.querySelectorAll('[data-lightbox-item]')].map((link) => ({
                src: link.getAttribute('href'),
                alt: link.querySelector('img')?.getAttribute('alt') || '',
                caption: link.dataset.caption || '',
            }));
        },

        get current() {
            return this.items[this.index] || { src: '', alt: '', caption: '' };
        },

        get src() {
            return this.current.src;
        },

        get alt() {
            return this.current.alt;
        },

        get caption() {
            return this.current.caption;
        },

        get counter() {
            return `${this.index + 1} of ${this.items.length}`;
        },

        get several() {
            return this.items.length > 1;
        },

        open(index) {
            this.index = index;
            this.$refs.dialog.showModal();
        },

        close() {
            this.$refs.dialog.close();
        },

        next() {
            this.index = (this.index + 1) % this.items.length;
        },

        previous() {
            this.index = (this.index - 1 + this.items.length) % this.items.length;
        },

        item: {
            ['@click.prevent']() {
                const links = [...this.$root.querySelectorAll('[data-lightbox-item]')];
                this.open(links.indexOf(this.$el));
            },
        },

        dialog: {
            ['@keydown.right']() {
                this.next();
            },
            ['@keydown.left']() {
                this.previous();
            },
            // A click on the dark backdrop closes the viewer.
            ['@click'](event) {
                if (event.target === this.$el) {
                    this.close();
                }
            },
        },
    }));
};
