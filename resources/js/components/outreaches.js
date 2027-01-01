// Recent work on the Home page: the years sit on a line, and one outreach shows
// at a time below them. It moves on by itself: a thin bar under the current year
// fills, and when it is full the next outreach fades in (after the last, the first).
// Choosing a year, or swiping on a phone, shows that outreach and stops the
// automatic change. It waits while the visitor points at it or tabs into it, and
// while it is off screen, and never moves by itself for visitors who ask for
// reduced motion.
//
// Without JavaScript every outreach is listed in full and each year links to it.
export default (Alpine) => {
    Alpine.data('outreaches', () => ({
        active: 0,

        init() {
            const root = this.$el;
            this.years = [...root.querySelectorAll('[data-year]')];
            this.slides = [...root.querySelectorAll('[data-slide]')];
            if (this.years.length === 0) {
                return;
            }

            // Tabs for assistive technology: the years choose, the slides are their panels.
            this.$refs.years.setAttribute('role', 'tablist');
            this.years.forEach((year, i) => {
                year.parentElement.setAttribute('role', 'presentation');
                year.setAttribute('role', 'tab');
                year.setAttribute('aria-controls', this.slides[i].id);
                this.slides[i].setAttribute('role', 'tabpanel');
                this.slides[i].setAttribute('aria-labelledby', year.id);

                year.addEventListener('click', (event) => {
                    event.preventDefault();
                    this.show(i, true);
                });
                year.addEventListener('keydown', (event) => {
                    const step = { ArrowRight: 1, ArrowLeft: -1 }[event.key];
                    if (step) {
                        event.preventDefault();
                        this.show((i + step + this.years.length) % this.years.length, true);
                        this.years[this.active].focus();
                    }
                });
            });

            // The bar under the current year sets the pace: when it fills, move on.
            root.addEventListener('animationend', (event) => {
                if (event.animationName === 'outreach-progress') {
                    this.show((this.active + 1) % this.years.length);
                }
            });

            const hold = (held) => root.toggleAttribute('data-held', held);
            root.addEventListener('pointerenter', () => hold(true));
            root.addEventListener('pointerleave', () => hold(false));
            root.addEventListener('focusin', () => hold(true));
            root.addEventListener('focusout', (event) => hold(root.contains(event.relatedTarget)));
            new IntersectionObserver(([entry]) => root.toggleAttribute('data-away', !entry.isIntersecting), { threshold: 0.3 }).observe(root);

            // Swipe on touch screens.
            let startX = null;
            root.addEventListener('touchstart', (event) => {
                startX = event.touches[0].clientX;
            }, { passive: true });
            root.addEventListener('touchend', (event) => {
                const distance = startX === null ? 0 : event.changedTouches[0].clientX - startX;
                startX = null;
                if (Math.abs(distance) > 50) {
                    this.show((this.active + (distance < 0 ? 1 : -1) + this.years.length) % this.years.length, true);
                }
            }, { passive: true });

            const start = Math.min(Math.max(0, Number(root.dataset.start) || 0), this.years.length - 1);
            this.show(start);
            if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                root.setAttribute('data-playing', '');
            }
            root.setAttribute('data-ready', '');
        },

        show(index, chosen = false) {
            if (chosen) {
                this.$el.removeAttribute('data-playing');
            }
            this.active = index;

            this.years.forEach((year, i) => {
                year.toggleAttribute('data-active', i === index);
                year.toggleAttribute('data-passed', i < index);
                year.setAttribute('aria-selected', String(i === index));
                year.tabIndex = i === index ? 0 : -1;
            });
            // Passed years fill the line up to the current one (see app.css).
            this.slides.forEach((slide, i) => slide.toggleAttribute('data-active', i === index));
        },
    }));
};
