// Google Analytics and the Meta Pixel. The server includes this file only for
// visitors who accepted that kind of cookie, and only when an ID is set in
// Settings. It reads the IDs from <meta name="ef-analytics"> and <meta name="ef-pixel">.

const meta = (name) => document.querySelector(`meta[name="${name}"]`)?.content || '';

const loadScript = (src) => {
    const script = document.createElement('script');
    script.async = true;
    script.src = src;
    document.head.append(script);
};

const analyticsId = meta('ef-analytics');
if (/^G-[A-Z0-9]{4,20}$/.test(analyticsId)) {
    window.dataLayer = window.dataLayer || [];
    window.gtag = function gtag() {
        window.dataLayer.push(arguments);
    };
    window.gtag('js', new Date());
    window.gtag('config', analyticsId);
    loadScript('https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(analyticsId));
}

const pixelId = meta('ef-pixel');
if (/^\d{5,20}$/.test(pixelId) && !window.fbq) {
    const fbq = function fbq(...args) {
        if (fbq.callMethod) {
            fbq.callMethod(...args);
        } else {
            fbq.queue.push(args);
        }
    };
    fbq.push = fbq;
    fbq.loaded = true;
    fbq.version = '2.0';
    fbq.queue = [];
    window.fbq = fbq;
    window._fbq = fbq;
    loadScript('https://connect.facebook.net/en_US/fbevents.js');
    fbq('init', pixelId);
    fbq('track', 'PageView');
}
