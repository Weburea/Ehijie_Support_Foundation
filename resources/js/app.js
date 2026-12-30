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

// Lists the images in the build manifest so PHP views can use asset('resources/images/...').
export const images = import.meta.glob('../images/**/*.webp', { eager: true, query: '?url', import: 'default' });

document.documentElement.classList.add('js');

[header, menu, tabs, countdown, lightbox, share, video, heroVideo, involveForm, adminNav, cookieBanner].forEach((register) => register(Alpine));

window.Alpine = Alpine;
Alpine.start();
