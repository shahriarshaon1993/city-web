// CMS-CACHE-004: anonymous public pages are cached by the CDN and arrive without a session or XSRF
// cookie. The first time a visitor uses a form (focus inside it), the browser asks `/internal/csrf`
// for the cookies, so the submit that follows is accepted. Pages stay cacheable for everyone else.
import { csrf as csrfCookie } from '@/routes/internal';

let requested = false;

function hasToken(): boolean {
    return /(?:^|;\s*)XSRF-TOKEN=/.test(document.cookie);
}

/** Asks for the CSRF cookie once; a failed request is tried again on the next form focus. */
export function ensureCsrfCookie(): Promise<void> {
    if (requested || hasToken()) {
        return Promise.resolve();
    }

    requested = true;

    return fetch(csrfCookie.url(), {
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
    })
        .then(() => undefined)
        .catch(() => {
            requested = false;
        });
}

/** Client only. Forms that submit by `GET` (search) never need it. */
export function installCsrfCookie(): void {
    document.addEventListener(
        'focusin',
        (event) => {
            const form =
                event.target instanceof Element
                    ? event.target.closest('form')
                    : null;

            if (form && form.getAttribute('method')?.toLowerCase() !== 'get') {
                void ensureCsrfCookie();
            }
        },
        { passive: true },
    );
}
