import { store as clientErrorsStore } from '@/routes/client-errors';

// SEO-ANA-006 / HERO-028: browser errors are posted to `/internal/client-errors` (rate-limited
// 10/min/IP on the server) and show up in the admin Errors view. Anonymous: the report carries a
// source name, a message and the page address; the server drops the query string.
const MAX_PER_PAGE = 5;
const sent = new Set<string>();

// Messages that are browser noise, not site bugs.
const IGNORED = [
    /^Script error\.?$/i,
    /ResizeObserver loop/i,
    /Non-Error promise rejection/i,
    /^Load failed$/i,
    /^Failed to fetch$/i,
    /^NetworkError/i,
];

/** Sends one report with `sendBeacon` (survives navigation); a source+message pair is sent once per page view. */
export function reportClientError(source: string, message: string): void {
    const text = message.trim().slice(0, 500);
    const key = `${source}|${text}`;

    if (
        text === '' ||
        sent.has(key) ||
        sent.size >= MAX_PER_PAGE ||
        IGNORED.some((pattern) => pattern.test(text))
    ) {
        return;
    }

    sent.add(key);

    try {
        navigator.sendBeacon?.(
            clientErrorsStore.url(),
            new Blob(
                [
                    JSON.stringify({
                        source,
                        message: text,
                        url: window.location.href,
                    }),
                ],
                { type: 'application/json' },
            ),
        );
    } catch {
        // Reporting must never raise a second error.
    }
}

function fileName(path: string | undefined): string {
    return (path ?? '').split('?')[0].split('/').pop() ?? '';
}

/** Listens for uncaught errors and unhandled promise rejections (client only; call from `app.ts`). */
export function installClientErrorReporting(): void {
    window.addEventListener('error', (event) => {
        // Resource load errors (an <img> that 404s) arrive without a message: not a script error.
        if (
            !event.message ||
            /^(chrome|moz|safari)-extension:/.test(event.filename)
        ) {
            return;
        }

        const where = event.filename
            ? ` (${fileName(event.filename)}:${event.lineno})`
            : '';

        reportClientError('window-error', `${event.message}${where}`);
    });

    window.addEventListener('unhandledrejection', (event) => {
        const reason: unknown = event.reason;
        const message =
            reason instanceof Error
                ? `${reason.name}: ${reason.message}`
                : typeof reason === 'string'
                  ? reason
                  : '';

        reportClientError('unhandled-rejection', message);
    });
}
