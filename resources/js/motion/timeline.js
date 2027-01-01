// Timelines come in with scroll: each year's dot appears, then its text rises in,
// one after another. Scrolling back reverses it. Mark the list with
// data-motion="timeline"; a dot inside an item is marked .timeline-dot, and its
// text, if not all of the item, data-timeline-text. Used by
// the years of Recent work on the Home page and the list on the About page.
export default (gsap) => {
    document.querySelectorAll('[data-motion="timeline"]').forEach((list) => {
        const items = [...list.children];
        if (items.length === 0) {
            return;
        }

        const steps = gsap.timeline({
            defaults: { ease: 'none' },
            // clamp() keeps the start and end inside the page, so a timeline near the
            // bottom still finishes.
            scrollTrigger: { trigger: list, start: 'clamp(top 90%)', end: 'clamp(top 45%)', scrub: 0.3 },
        });

        items.forEach((item, i) => {
            const dot = item.querySelector('.timeline-dot');
            if (dot) {
                steps.from(dot, { scale: 0, duration: 0.4 }, i * 0.5);
            }
            // Text marked data-timeline-text, or else everything in the item but its dot.
            const marked = [...item.querySelectorAll('[data-timeline-text]')];
            const text = marked.length > 0 ? marked : [...item.children].filter((child) => child !== dot);
            steps.from(text, { autoAlpha: 0, y: 16, duration: 0.5 }, i * 0.5 + 0.1);
        });
    });
};
