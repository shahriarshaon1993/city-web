/**
 * NFR-SEC-13: the Content-Security-Policy nonce of this page, taken from the script tag the server
 * rendered with it (the browser hides the attribute but keeps the `nonce` property). Scripts and styles
 * the app adds at runtime carry it, so the policy lets them run. Undefined during SSR and when the
 * policy is off (local Vite dev server).
 */
export function cspNonce(): string | undefined {
    if (typeof document === 'undefined') {
        return undefined;
    }

    const element = document.querySelector<HTMLScriptElement>('script[nonce]');

    return element?.nonce || undefined;
}
