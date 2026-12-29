// Alpine's CSP build works with the site's Content-Security-Policy (no eval).
// Components are registered here in step 2. Every page must still work without JavaScript.
import Alpine from '@alpinejs/csp';

window.Alpine = Alpine;
Alpine.start();
