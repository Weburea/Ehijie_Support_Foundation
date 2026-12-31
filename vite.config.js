import { defineConfig } from 'vite';
import tailwindcss from '@tailwindcss/vite';

// Alpine's CSP build reads every global once at start-up, to keep them out of reach of
// x- expressions. Two kinds of global are skipped, the same way Alpine already skips
// styleMedia and sharedStorage:
// - window.fence makes Chrome log a "FencedFrame" deprecation (a Lighthouse Best
//   Practices failure).
// - innerWidth, scrollY and the other window measurements force the browser to lay out
//   the whole page before its first paint (about 270ms on a mid-range phone). They are
//   plain numbers, so leaving them out changes nothing Alpine protects.
// Remove this once Alpine skips them itself.
const skippedGlobals = ['fence', 'innerWidth', 'innerHeight', 'outerWidth', 'outerHeight', 'scrollX', 'scrollY', 'pageXOffset', 'pageYOffset', 'screenX', 'screenY', 'screenLeft', 'screenTop'];
const alpineSkipGlobals = {
    name: 'alpine-skip-globals',
    transform(code, id) {
        if (!id.includes('@alpinejs/csp')) {
            return null;
        }
        const patched = code.replace('key === "styleMedia" || key === "sharedStorage"', `key === "styleMedia" || key === "sharedStorage" || ${JSON.stringify(skippedGlobals)}.includes(key)`);
        if (patched === code) {
            this.warn('Alpine CSP: the global skip list was not found; check alpineSkipGlobals in vite.config.js.');
        }

        return { code: patched, map: null };
    },
};

// Trix adds its base styles in a <style> tag when the editor first loads. The site's
// security policy blocks inline styles (a console error on every admin page), and the
// same rules are already in resources/css/admin.css, so Trix is told not to add them.
const trixNoInlineStyle = {
    name: 'trix-no-inline-style',
    transform(code, id) {
        if (!/[\\/]trix[\\/]dist[\\/][^\\/]+\.js$/.test(id)) {
            return null;
        }
        const patched = code.replace(/(\w+)=function\((\w),(\w)\)\{\w+\(\2\)\.textContent=\3\.replace\(\/%t\/g,\2\)\}/, '$1=function(){}');
        if (patched === code) {
            this.warn('Trix: the style insertion was not found; check trixNoInlineStyle in vite.config.js.');
        }

        return { code: patched, map: null };
    },
};

// Builds into public/assets/build with a manifest that asset() reads.
// Node is only used here, on a developer's computer. The live server never runs it.
export default defineConfig({
    plugins: [tailwindcss(), alpineSkipGlobals, trixNoInlineStyle],
    publicDir: false,
    base: './',
    build: {
        outDir: 'public/assets/build',
        emptyOutDir: true,
        manifest: true,
        rollupOptions: {
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/admin.js', 'resources/js/tracking.js'],
        },
    },
});
