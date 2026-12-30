// Motion for the public pages, with GSAP and ScrollTrigger. app.js loads this file
// only on pages that use it, and never for visitors who ask for reduced motion.
// Everything here only adds movement: every page is complete without it.
//
// Rules from the plan: headings rise line by line, photos reveal from behind a
// pattern strip, numbers count once, the timeline moves with scroll. Each lasts
// 0.4 to 0.8 seconds. Anything already on screen when the page opens is left
// still, so nothing flickers.
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { SplitText } from 'gsap/SplitText';

import headings from './headings.js';
import photos from './photos.js';
import counters from './counters.js';
import timeline from './timeline.js';

gsap.registerPlugin(ScrollTrigger, SplitText);

// True for elements that start below the first screen, so they can wait for the visitor.
const later = (element) => element.getBoundingClientRect().top > window.innerHeight * 0.92;

export default function start() {
    headings(gsap, SplitText, later);
    photos(gsap, later);
    counters(gsap, later);
    timeline(gsap);

    // Sections marked render-later (and late images) change the page height as they
    // appear, which moves every trigger below them. Measure again when that happens.
    let pending = 0;
    new ResizeObserver(() => {
        clearTimeout(pending);
        pending = setTimeout(() => ScrollTrigger.refresh(), 200);
    }).observe(document.body);
}
