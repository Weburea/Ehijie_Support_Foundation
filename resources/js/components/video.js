// A YouTube video that loads only when the visitor clicks it. Without JavaScript,
// the link opens the video on YouTube.
//
// YouTube counts as marketing cookies. If the visitor has not accepted those,
// the first click asks first: play this one video, or watch it on YouTube.
//
// <div x-data="video" data-video-id="abc123" data-title="...">
//   <a href="https://www.youtube.com/watch?v=abc123" x-bind="trigger">...</a>
//   <div hidden x-bind="askBox"> ... <button x-bind="allow">Play this video</button> ... </div>
//   <template x-if="playing"><iframe x-bind="frame"></iframe></template>
// </div>
export default (Alpine) => {
    Alpine.data('video', () => ({
        playing: false,
        asking: false,

        get notPlaying() {
            return !this.playing && !this.asking;
        },

        trigger: {
            ['@click.prevent']() {
                if (document.documentElement.dataset.marketing === '1') {
                    this.playing = true;
                } else {
                    this.asking = true;
                }
            },
        },

        askBox: {
            [':hidden']() {
                return !this.asking;
            },
        },

        allow: {
            ['@click']() {
                this.asking = false;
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
