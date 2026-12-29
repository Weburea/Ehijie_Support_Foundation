// Background video for the Home hero. The <video> has a poster and no source, so
// nothing downloads without JavaScript. On tablets and larger it plays muted on a
// loop; on phones it waits for a tap, to save data. It never starts by itself for
// visitors who ask for reduced motion, and it can always be paused.
export default (Alpine) => {
    Alpine.data('heroVideo', () => ({
        playing: false,
        loaded: false,

        init() {
            const video = this.$refs.video;
            const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const large = window.matchMedia('(min-width: 640px)').matches;
            const saveData = navigator.connection?.saveData === true;

            video.addEventListener('playing', () => {
                this.playing = true;
            });
            video.addEventListener('pause', () => {
                this.playing = false;
            });

            if (large && !reduced && !saveData) {
                this.load();
                video.play().catch(() => {});
            }
        },

        load() {
            if (this.loaded) {
                return;
            }
            const video = this.$refs.video;
            const large = window.matchMedia('(min-width: 640px)').matches;
            video.src = large ? video.dataset.srcLarge : video.dataset.srcSmall;
            this.loaded = true;
        },

        get label() {
            return this.playing ? 'Pause video' : 'Play video';
        },

        get notPlaying() {
            return !this.playing;
        },

        toggle() {
            const video = this.$refs.video;
            if (video.paused) {
                this.load();
                video.play().catch(() => {});
            } else {
                video.pause();
            }
        },
    }));
};
