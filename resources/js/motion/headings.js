// Section headings rise into place line by line, once, as they scroll into view.
// Every .heading-section in the page body takes part; add data-motion="heading" to
// include another heading. SplitText keeps the full heading for screen readers and
// splits again if fonts load late or the window is resized.
export default (gsap, SplitText, later) => {
    document.querySelectorAll('main .heading-section, [data-motion="heading"]').forEach((heading) => {
        if (!later(heading)) {
            return;
        }

        SplitText.create(heading, {
            type: 'lines',
            mask: 'lines',
            autoSplit: true,
            onSplit: (split) => gsap.from(split.lines, {
                yPercent: 110,
                duration: 0.7,
                ease: 'power3.out',
                stagger: 0.08,
                scrollTrigger: { trigger: heading, start: 'top 88%', once: true },
            }),
        });
    });
};
