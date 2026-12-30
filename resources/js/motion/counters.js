// A number counts up once, as it scrolls into view.
// <span aria-hidden="true" data-motion="count" data-value="1200" data-suffix="+">1,200+</span>
// The finished number stays in the page for screen readers in a separate sr-only copy.
export default (gsap, later) => {
    document.querySelectorAll('[data-motion="count"]').forEach((element) => {
        const value = Number(element.dataset.value);
        if (!Number.isFinite(value) || value <= 0 || !later(element)) {
            return;
        }

        const suffix = element.dataset.suffix || '';
        const show = (n) => {
            element.textContent = Math.round(n).toLocaleString('en-NG') + suffix;
        };
        const counter = { n: 0 };
        show(0);

        gsap.to(counter, {
            n: value,
            duration: 0.8,
            ease: 'power2.out',
            scrollTrigger: { trigger: element, start: 'top 90%', once: true },
            onUpdate: () => show(counter.n),
            onComplete: () => show(value),
        });
    });
};
