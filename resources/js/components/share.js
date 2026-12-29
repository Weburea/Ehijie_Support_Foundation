// Share buttons. The WhatsApp, Facebook, X and LinkedIn links work without
// JavaScript. Copy link and the phone's own share sheet need it, so they use x-cloak.
//
// <div x-data="share" data-url="https://..." data-title="...">
export default (Alpine) => {
    Alpine.data('share', () => ({
        url: '',
        title: '',
        copied: false,
        canShare: false,

        init() {
            this.url = this.$el.dataset.url || window.location.href;
            this.title = this.$el.dataset.title || document.title;
            this.canShare = typeof navigator.share === 'function';
        },

        get copyLabel() {
            return this.copied ? 'Link copied' : 'Copy link';
        },

        async copy() {
            try {
                await navigator.clipboard.writeText(this.url);
                this.copied = true;
                setTimeout(() => {
                    this.copied = false;
                }, 2500);
            } catch {
                window.prompt('Copy this link:', this.url);
            }
        },

        async shareNative() {
            try {
                await navigator.share({ title: this.title, url: this.url });
            } catch {
                // The visitor closed the share sheet.
            }
        },
    }));
};
