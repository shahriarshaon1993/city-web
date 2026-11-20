import { createInertiaApp } from '@inertiajs/vue3';
import type { DefineComponent } from 'vue';
import { installClientErrorReporting } from '@/lib/client-errors';
import { cspNonce } from '@/lib/csp';
import { installCsrfCookie } from '@/lib/csrf';
import SiteLayout from '@/layouts/SiteLayout.vue';
import { installMotionDirectives } from '@/motion/directives';

// Public entry (ARC-008): only pages/Site/* are bundled here, so no admin
// chunk ever reaches a public route (SEO-PERF-004). Also the SSR entry.
const pages = import.meta.glob<{ default: DefineComponent }>(
    './pages/Site/**/*.vue',
);

// SEO-ANA-006: uncaught browser errors reach the admin Errors view (never during SSR).
if (typeof window !== 'undefined') {
    installClientErrorReporting();
    installCsrfCookie();
}

void createInertiaApp({
    // NFR-SEC-13: the progress bar's style element carries the page's CSP nonce.
    nonce: cspNonce(),
    // `seo.title` is final: the template is applied server-side (SEO-ONP-001).
    title: (title) => title,
    resolve: async (name) => {
        const page = pages[`./pages/${name}.vue`];

        if (!page) {
            throw new Error(`Page not found: ${name}`);
        }

        return (await page()).default;
    },
    layout: () => SiteLayout,
    // v-reveal / v-split / v-mask / v-counter: no-ops until the lazy motion
    // runtime loads (design/motion.md §8.5), and ignored during SSR.
    withApp(app) {
        installMotionDirectives(app);
    },
    // MOT-PAGE: coral-500 bar after 150 ms (same delay as the main dim).
    progress: {
        color: 'var(--coral-500)',
        delay: 150,
        showSpinner: false,
    },
});
