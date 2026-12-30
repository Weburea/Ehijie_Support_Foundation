// A photo is uncovered from the bottom up, with the woven pattern strip riding the
// edge, once, as it scrolls into view. Mark the photo's container with
// data-motion="photo"; the first image inside is wrapped in a frame that clips it.
export default (gsap, later) => {
    document.querySelectorAll('[data-motion="photo"]').forEach((container) => {
        const image = container.querySelector('img');
        if (!image || !later(container)) {
            return;
        }

        const frame = document.createElement('span');
        frame.className = 'motion-photo';
        frame.style.borderRadius = getComputedStyle(image).borderRadius;
        if (image.classList.contains('h-full')) {
            frame.style.height = '100%';
        }
        image.replaceWith(frame);
        frame.append(image);

        const strip = document.createElement('span');
        strip.className = 'motion-strip pattern-strip';
        strip.setAttribute('aria-hidden', 'true');
        frame.append(strip);

        gsap.timeline({
            scrollTrigger: { trigger: container, start: 'top 85%', once: true },
            onComplete: () => strip.remove(),
        })
            .fromTo(image, { clipPath: 'inset(100% 0% 0% 0%)', scale: 1.06 }, { clipPath: 'inset(0% 0% 0% 0%)', scale: 1, duration: 0.8, ease: 'power3.inOut' })
            .fromTo(strip, { top: '100%' }, { top: '0%', duration: 0.8, ease: 'power3.inOut' }, 0)
            .to(strip, { autoAlpha: 0, duration: 0.2 });
    });
};
