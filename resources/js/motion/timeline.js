// The Recent work timeline moves with scroll: each year's dot appears, its card
// rises in, then the line draws on to the next year. Scrolling back reverses it.
// Mark the list with data-motion="timeline". The line is each item's ::before,
// uncovered by the --draw custom property (see app.css), which defaults to fully drawn.
//
// The years sit side by side in a row that slides (see the carousel component), so
// the whole row finishes while it comes into view, cards beyond the screen included.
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
            scrollTrigger: { trigger: list, start: 'clamp(top 90%)', end: 'clamp(top 40%)', scrub: 0.3 },
        });

        items.forEach((item, i) => {
            const dot = item.querySelector('.timeline-dot');
            const content = [...item.children].filter((child) => child !== dot);

            if (dot) {
                steps.from(dot, { scale: 0, duration: 0.4 }, i * 0.6);
            }
            steps.from(content, { autoAlpha: 0, y: 24, duration: 0.6 }, i * 0.6 + 0.1);
            if (i < items.length - 1) {
                steps.fromTo(item, { '--draw': 0 }, { '--draw': 1, duration: 0.6 }, i * 0.6 + 0.3);
            }
        });
    });
};
