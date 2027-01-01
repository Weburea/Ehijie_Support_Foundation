// Recent work on the Home page: the row of outreach cards moves on by itself,
// one card every few seconds, and starts again at the beginning after the last.
//
// It stops while the visitor points at it, tabs into it or touches it, while it
// is off screen or the tab is hidden, and for good once the visitor presses Pause.
// It never moves by itself for visitors who ask for reduced motion. Without
// JavaScript the row can still be swiped or scrolled.
const DELAY = 5000;

export default (Alpine) => {
    Alpine.data('carousel', () => ({
        playing: false,
        scrollable: false,
        held: false,
        visible: false,
        timer: 0,

        init() {
            const root = this.$el;
            const track = this.$refs.track;
            this.smooth = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
            this.playing = this.smooth === 'smooth';

            root.addEventListener('pointerenter', () => this.hold(true));
            root.addEventListener('pointerleave', () => this.hold(false));
            root.addEventListener('focusin', () => this.hold(true));
            root.addEventListener('focusout', (event) => {
                if (!root.contains(event.relatedTarget)) {
                    this.hold(false);
                }
            });
            // A swipe means the visitor has taken over.
            track.addEventListener('touchstart', () => this.stop(), { passive: true });
            document.addEventListener('visibilitychange', () => this.schedule());

            new IntersectionObserver(([entry]) => {
                this.visible = entry.isIntersecting;
                this.schedule();
            }, { threshold: 0.35 }).observe(root);

            // Controls only when there is more than fits on screen.
            const measure = () => {
                this.scrollable = track.scrollWidth > track.clientWidth + 8;
                this.schedule();
            };
            new ResizeObserver(measure).observe(track);
            measure();
        },

        hold(value) {
            this.held = value;
            this.schedule();
        },

        schedule() {
            clearInterval(this.timer);
            if (this.playing && this.scrollable && this.visible && !this.held && !document.hidden) {
                this.timer = setInterval(() => this.move(1), DELAY);
            }
        },

        // The distance from one card to the next.
        step() {
            const [first, second] = this.$refs.track.children;
            return second ? second.offsetLeft - first.offsetLeft : this.$refs.track.clientWidth;
        },

        move(direction) {
            const track = this.$refs.track;
            const atEnd = track.scrollLeft + track.clientWidth >= track.scrollWidth - 8;
            const atStart = track.scrollLeft <= 8;

            if (direction > 0 && atEnd) {
                track.scrollTo({ left: 0, behavior: this.smooth });
            } else if (direction < 0 && atStart) {
                track.scrollTo({ left: track.scrollWidth, behavior: this.smooth });
            } else {
                track.scrollBy({ left: direction * this.step(), behavior: this.smooth });
            }
        },

        next() {
            this.move(1);
            this.schedule();
        },

        prev() {
            this.move(-1);
            this.schedule();
        },

        stop() {
            this.playing = false;
            this.schedule();
        },

        toggle() {
            this.playing = !this.playing;
            this.schedule();
        },

        get notPlaying() {
            return !this.playing;
        },

        get toggleLabel() {
            return this.playing ? 'Pause the slideshow' : 'Play the slideshow';
        },
    }));
};
