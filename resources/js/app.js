// Alpine's CSP build works with the site's Content-Security-Policy (no eval).
// Every page must still work without JavaScript; components only improve it.
import Alpine from '@alpinejs/csp';

import header from './components/header.js';
import menu from './components/menu.js';
import tabs from './components/tabs.js';
import countdown from './components/countdown.js';
import lightbox from './components/lightbox.js';
import share from './components/share.js';
import video from './components/video.js';
import heroVideo from './components/hero-video.js';
import involveForm from './components/involve-form.js';
import adminNav from './components/admin-nav.js';
import cookieBanner from './components/cookie-banner.js';
import seoPreview from './components/seo-preview.js';
import photoUpload from './components/photo-upload.js';
import outreaches from './components/outreaches.js';
import passwordToggle from './components/password-toggle.js';

// Lists the images in the build manifest so PHP views can use asset('resources/images/...').
export const images = import.meta.glob('../images/**/*.webp', { eager: true, query: '?url', import: 'default' });

document.documentElement.classList.add('js');

[header, menu, tabs, countdown, lightbox, share, video, heroVideo, involveForm, adminNav, cookieBanner, seoPreview, photoUpload, outreaches, passwordToggle].forEach((register) => register(Alpine));

window.Alpine = Alpine;
Alpine.start();

// Motion is a separate file, fetched only on pages that use it and never for
// visitors who ask their device for reduced motion. It only moves things further
// down the page, so it waits until the visitor first scrolls, taps or uses the
// keyboard: the first screen never waits for it, and a visitor who does not scroll
// spends no data or battery on it.
if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches && document.querySelector('main .heading-section, [data-motion]')) {
    const triggers = ['scroll', 'pointerdown', 'keydown', 'touchstart'];
    const startMotion = () => {
        triggers.forEach((name) => window.removeEventListener(name, startMotion));
        import('./motion/index.js').then((motion) => motion.default()).catch(() => {});
    };
    triggers.forEach((name) => window.addEventListener(name, startMotion, { passive: true }));
}
