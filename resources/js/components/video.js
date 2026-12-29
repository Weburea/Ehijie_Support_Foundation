// A YouTube video that loads only when the visitor clicks it. Without JavaScript,
// the link opens the video on YouTube.
//
// <div x-data="video" data-video-id="abc123" data-title="...">
//   <a href="https://www.youtube.com/watch?v=abc123" x-bind="trigger">...</a>
//   <template x-if="playing"><iframe x-bind="frame"></iframe></template>
// </div>
export default (Alpine) => {
    Alpine.data('video', () => ({
        playing: false,

        get notPlaying() {
            return !this.playing;
        },

        trigger: {
            ['@click.prevent']() {
                this.playing = true;
            },
        },

        frame: {
            [':src']() {
                return 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(this.$root.dataset.videoId) + '?autoplay=1&rel=0';
            },
            [':title']() {
                return this.$root.dataset.title || 'Video';
            },
            [':allow']() {
                return 'autoplay; encrypted-media; picture-in-picture';
            },
            [':allowfullscreen']() {
                return true;
            },
        },
    }));
};
