// Admin forms: the "Preview on Google" in the Search and sharing panel follows
// what is typed. Empty boxes fall back to the item's title and summary, as the
// website does. Without JavaScript the preview shows the saved values.
export default (Alpine) => {
    Alpine.data('seoPreview', () => ({
        title: '',
        description: '',

        init() {
            const panel = this.$el;
            const form = panel.closest('form');
            const value = (selector, root = form) => root?.querySelector(selector)?.value.trim() ?? '';

            const update = () => {
                const name = value('[name="seo_title"]', panel) || value('[name="title"]') || panel.dataset.title || '';
                this.title = name !== '' ? `${name} | ${panel.dataset.site}` : panel.dataset.site;
                this.description = value('[name="seo_description"]', panel)
                    || value('[name="summary"], [name="excerpt"], [name="intro"]')
                    || panel.dataset.description
                    || 'Google will choose some text from the page.';
            };

            form?.addEventListener('input', update);
            update();
        },
    }));
};
