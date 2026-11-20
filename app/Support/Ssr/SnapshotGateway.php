<?php

namespace App\Support\Ssr;

use App\Models\SsrSnapshot;
use Closure;
use Illuminate\Foundation\Http\Middleware\Concerns\ExcludesPaths;
use Illuminate\Http\Request;
use Inertia\ResolvesCallables;
use Inertia\Ssr\DisablesSsr;
use Inertia\Ssr\ExcludesSsrPaths;
use Inertia\Ssr\Gateway;
use Inertia\Ssr\Response;
use Throwable;

/**
 * SEO-REN-03: Inertia's SSR gateway for a host without Node. On a full-page GET it looks up the snapshot
 * the GitHub renderer uploaded for this address and serves it only when its props hash equals the hash of
 * the page being asked for (a hash match guarantees it is never stale). Anything else returns `null`, so
 * Inertia sends the client-rendered shell with the server-rendered head (SEO-REN-06) and the miss is
 * counted. On a VPS, set `INERTIA_SSR_ENABLED=true` and Inertia's own HTTP gateway takes over (SEO-REN-07).
 *
 * The stored markup is wrapped with the *current* page object, so the visitor's own props (cookie choice,
 * form tokens) reach Vue, which then hydrates the matching markup.
 */
class SnapshotGateway implements DisablesSsr, ExcludesSsrPaths, Gateway
{
    use ExcludesPaths;
    use ResolvesCallables;

    /** The request attribute that tells `CountSnapshotMisses` which address missed. */
    public const string MISS_ATTRIBUTE = 'snapshot.miss';

    /** @var array<int, string> */
    protected $except = [];

    protected Closure|bool|null $disabled = null;

    /**
     * The pipeline is on when an upload secret exists and live SSR is off.
     */
    public static function active(): bool
    {
        return filled(config('snapshots.hmac_secret')) && ! config('inertia.ssr.enabled');
    }

    /**
     * @param  array<string, mixed>  $page
     */
    public function dispatch(array $page, ?Request $request = null): ?Response
    {
        $request ??= request();

        if (! self::active() || ! $request->isMethod('GET') || $this->isDisabled($request) || $request->attributes->has('preview')) {
            return null;
        }

        $url = SnapshotUrl::normalise((string) ($page['url'] ?? ''));

        if ($url === null) {
            return null;
        }

        try {
            $hash = PropsHasher::hash($page);
            $snapshot = SsrSnapshot::query()->where('url_hash', SnapshotUrl::hash($url))->first(['id', 'props_hash']);

            if ($snapshot !== null && hash_equals($snapshot->props_hash, $hash)) {
                $markup = SsrSnapshot::query()->whereKey($snapshot->id)->value('body');

                if (is_string($markup) && $markup !== '') {
                    return new Response($this->head($page), $this->body($page, $markup));
                }
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        $request->attributes->set(self::MISS_ATTRIBUTE, $url);

        return null;
    }

    public function disable(Closure|bool $condition): void
    {
        $this->disabled = $condition;
    }

    /**
     * @param  array<int, string>|string  $paths
     */
    public function except(array|string $paths): void
    {
        $this->except = array_merge($this->except, (array) $paths);
    }

    private function isDisabled(Request $request): bool
    {
        if ($this->disabled !== null && $this->resolveCallable($this->disabled)) {
            return true;
        }

        return $this->inExceptArray($request);
    }

    /**
     * @param  array<string, mixed>  $page
     */
    private function head(array $page): string
    {
        $seo = $page['props']['seo'] ?? null;

        return trim(view('partials.seo-head', ['seo' => is_array($seo) ? $seo : null])->render());
    }

    /**
     * The same two parts Inertia's SSR server returns: the page object script and the root element.
     *
     * @param  array<string, mixed>  $page
     */
    private function body(array $page, string $markup): string
    {
        $json = json_encode($page, JSON_HEX_TAG | JSON_THROW_ON_ERROR);

        return '<script data-page="app" type="application/json">'.$json.'</script><div data-server-rendered="true" id="app">'.$markup.'</div>';
    }
}
