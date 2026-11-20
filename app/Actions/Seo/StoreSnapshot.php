<?php

namespace App\Actions\Seo;

use App\Actions\Cdn\RequestCdnPurge;
use App\Models\SnapshotMiss;
use App\Models\SsrSnapshot;
use App\Support\Ssr\PropsHasher;
use App\Support\Ssr\SnapshotMarkup;
use App\Support\Ssr\SnapshotUrl;
use Illuminate\Validation\ValidationException;
use JsonException;

/**
 * SEO-REN-02 / SEO-REN-05: stores the markup the GitHub renderer produced for one address. The renderer
 * sends the page object it rendered (as the exact JSON text the site returned) and the SSR `body`; the
 * props hash is computed here with the same `PropsHasher` the gateway uses, so both sides agree. One row
 * per address: a new render replaces the old one, and a stored snapshot ends the address's miss count.
 */
final class StoreSnapshot
{
    public function __construct(private readonly RequestCdnPurge $purge) {}

    public function handle(string $url, string $pageJson, string $body): SsrSnapshot
    {
        $normalised = SnapshotUrl::normalise($url) ?? throw ValidationException::withMessages(['url' => 'The address must be a path such as /projects/lakeview.']);

        try {
            /** @var mixed $page */
            $page = json_decode($pageJson, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw ValidationException::withMessages(['page' => 'The page object is not valid JSON.']);
        }

        if (! is_array($page) || ! is_array($page['props'] ?? null) || ! is_string($page['version'] ?? null) || $page['version'] === '') {
            throw ValidationException::withMessages(['page' => 'The page object needs props and a version.']);
        }

        if (SnapshotUrl::normalise((string) ($page['url'] ?? '')) !== $normalised) {
            throw ValidationException::withMessages(['url' => 'The address does not match the page object.']);
        }

        $markup = SnapshotMarkup::extract($body) ?? throw ValidationException::withMessages(['body' => 'The body has no rendered page.']);

        $snapshot = SsrSnapshot::query()->updateOrCreate(
            ['url_hash' => SnapshotUrl::hash($normalised)],
            [
                'url' => $normalised,
                'props_hash' => PropsHasher::hash($page),
                'asset_version' => mb_substr($page['version'], 0, 64),
                'body' => $markup,
                'rendered_at' => now(),
            ],
        );

        SnapshotMiss::query()->where('url_hash', $snapshot->url_hash)->delete();

        // CMS-CACHE-004: a page the CDN cached as the client-rendered shell (or with older content) is replaced by the full copy.
        if ($snapshot->wasRecentlyCreated || $snapshot->wasChanged('props_hash')) {
            $this->purge->handle([$normalised]);
        }

        return $snapshot;
    }
}
