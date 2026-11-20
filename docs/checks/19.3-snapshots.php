<?php

/**
 * Phase 19.3 check: the snapshot pipeline's server side (SEO-REN-03/05/06/09) without GitHub: the props
 * hash, the gateway (hit / stale / miss), the signed upload, the debounced render request, the GitHub
 * dispatch (faked), the miss counter and the nightly purge. Needs the demo data (`php artisan db:seed`).
 * Everything runs inside a transaction that is rolled back; the cache entries it writes are removed again.
 * The end-to-end part (workflow + curl with a bingbot user agent) is in the card's manual Test.
 * Run: php artisan tinker --execute "require 'docs/checks/19.3-snapshots.php';"
 */

use App\Actions\Seo\PurgeSnapshots;
use App\Actions\Seo\RecordSnapshotMiss;
use App\Actions\Seo\RequestSnapshotRender;
use App\Actions\Seo\StoreSnapshot;
use App\Actions\Seo\TriggerSnapshotRender;
use App\Jobs\DispatchSnapshotRender;
use App\Models\Project;
use App\Models\SnapshotMiss;
use App\Models\SsrSnapshot;
use App\Support\Seo\SnapshotUrls;
use App\Support\Ssr\AssetVersion;
use App\Support\Ssr\PropsHasher;
use App\Support\Ssr\SnapshotGateway;
use App\Support\Ssr\SnapshotMarkup;
use App\Support\Ssr\SnapshotUrl;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;

$say = function (string $label, mixed $got, mixed $expect): void {
    echo ($got === $expect ? 'ok   ' : 'FAIL ').$label.': '.json_encode($got).($got === $expect ? '' : ' (expect '.json_encode($expect).')')."\n";
};
$yes = fn (string $label, bool $got) => $say($label, $got, true);

$markup = '<main><h1>Gemcon Lakeview</h1><dl><dt>Size</dt></dl></main>';
$body = '<script data-page="app" type="application/json">{"x":1}</script><div data-server-rendered="true" id="app">'.$markup.'</div>';
$page = [
    'component' => 'Site/Projects/Show',
    'url' => '/projects/check-me',
    'version' => 'v1:app',
    'props' => [
        'errors' => [],
        'ui' => ['consent' => null, 'motion' => ['animations' => true]],
        'forms' => ['spam' => ['honeypot' => ['name' => 'extra_note_aaa', 'valid_from' => 'T1']], 'consent' => ['x' => 'y']],
        'seo' => ['title' => 'Check me | Gemcon City', 'description' => null, 'robots' => 'index,follow', 'canonical' => 'https://example.test/projects/check-me', 'og' => ['type' => 'website', 'title' => 'Check me', 'description' => null, 'url' => 'https://example.test/projects/check-me', 'image' => null, 'image_alt' => null, 'site_name' => 'Gemcon City', 'locale' => 'en_GB'], 'twitter_card' => 'summary', 'json_ld' => [['@graph' => [['@type' => 'WebSite', 'name' => 'Gemcon City']]]]],
        'project' => ['name' => 'Gemcon Lakeview', 'price' => 1.0, 'tags' => ['a', 'b']],
    ],
];

echo "-- 1. props hash (SEO-REN-03)\n";
$hash = PropsHasher::hash($page);
$yes('64 hex characters', (bool) preg_match('/^[0-9a-f]{64}$/', $hash));

$volatile = $page;
$volatile['props']['errors'] = ['name' => ['Required']];
$volatile['props']['ui']['consent'] = ['version' => 1, 'analytics' => true, 'marketing' => false];
$volatile['props']['forms']['spam']['honeypot'] = ['name' => 'extra_note_zzz', 'valid_from' => 'T2'];
$volatile['props']['preview'] = ['ribbon' => true];
$say('errors, ui.consent, forms.spam and preview do not change the hash', PropsHasher::hash($volatile), $hash);

$reordered = $page;
$reordered['props'] = array_reverse($page['props'], true);
$say('key order does not change the hash', PropsHasher::hash($reordered), $hash);

$renamed = $page;
$renamed['props']['project']['name'] = 'Gemcon Lakeview Renamed';
$yes('a changed value changes the hash', PropsHasher::hash($renamed) !== $hash);

$rebuilt = $page;
$rebuilt['version'] = 'v2:app';
$yes('another asset version changes the hash', PropsHasher::hash($rebuilt) !== $hash);

$say('a JSON round trip keeps the hash (what the upload sees)', PropsHasher::hash(json_decode(json_encode($page), true)), $hash);

echo "-- 2. addresses\n";
$say('tracking parameters and the fragment are dropped', SnapshotUrl::normalise('/projects/x?utm_source=a&page=2&gclid=1#top'), '/projects/x?page=2');
$say('a protocol-relative address is refused', SnapshotUrl::normalise('//evil.test/x'), null);
$say('a full URL is refused', SnapshotUrl::normalise('https://evil.test/x'), null);
$say('the same page has one key', SnapshotUrl::hash('/projects'), SnapshotUrl::hash(SnapshotUrl::normalise('/projects?utm_medium=mail')));

echo "-- 3. markup\n";
$say('the inside of the root element is kept', SnapshotMarkup::extract($body), $markup);
$say('a body without the root element is refused', SnapshotMarkup::extract('<p>x</p>'), null);

echo "-- 4. upload (SEO-REN-05)\n";
config(['snapshots.hmac_secret' => 'check-secret', 'snapshots.token' => 'check-token', 'inertia.ssr.enabled' => false]);
DB::beginTransaction();

try {
    $store = app(StoreSnapshot::class);
    $row = $store->handle('/projects/check-me', json_encode($page), $body);
    $say('stored with the same hash the gateway computes', $row->props_hash, $hash);
    $say('stored markup is the inside of the root element', $row->body, $markup);
    $store->handle('/projects/check-me', json_encode($page), $body);
    $say('a second render replaces the row', SsrSnapshot::query()->where('url', '/projects/check-me')->count(), 1);

    try {
        $store->handle('/projects/other', json_encode($page), $body);
        $yes('a body for another address is refused', false);
    } catch (ValidationException $exception) {
        $yes('a body for another address is refused', isset($exception->errors()['url']));
    }

    try {
        $store->handle('/projects/check-me', json_encode($page), '<p>no root</p>');
        $yes('a body without a rendered page is refused', false);
    } catch (ValidationException $exception) {
        $yes('a body without a rendered page is refused', isset($exception->errors()['body']));
    }

    $kernel = app(Kernel::class);
    $upload = function (string $payload, ?string $signature = null, ?int $timestamp = null): int {
        $timestamp ??= time();
        $signature ??= hash_hmac('sha256', $timestamp.'.'.$payload, 'check-secret');
        $request = Request::create('/internal/snapshots', 'POST', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SNAPSHOT_TIMESTAMP' => (string) $timestamp,
            'HTTP_X_SNAPSHOT_SIGNATURE' => $signature,
        ], content: $payload);

        return app(Kernel::class)->handle($request)->getStatusCode();
    };
    $payload = json_encode(['url' => '/projects/check-me', 'page' => json_encode($page), 'body' => $body]);

    $say('a valid signature is accepted (204)', $upload($payload), 204);
    $say('a wrong signature is 401 (AC-REN-03)', $upload($payload, 'deadbeef'), 401);
    $say('a signature of other bytes is 401', $upload($payload.' ', hash_hmac('sha256', time().'.'.$payload, 'check-secret')), 401);
    $say('an old timestamp is 401', $upload($payload, null, time() - 400), 401);
    $say('a signed but invalid payload is 422', $upload(json_encode(['url' => '/x', 'page' => '{}', 'body' => 'x'])), 422);
    config(['snapshots.hmac_secret' => null]);
    $say('with no secret configured everything is 401', $upload($payload, 'anything'), 401);
    config(['snapshots.hmac_secret' => 'check-secret']);

    echo "-- 5. gateway (SEO-REN-03 / SEO-REN-06)\n";
    $gateway = app(SnapshotGateway::class);
    $get = Request::create('/projects/check-me');

    $hit = $gateway->dispatch($page, $get);
    $yes('a matching snapshot is served', $hit !== null);
    $yes('the body has the stored markup', $hit !== null && str_contains($hit->body, $markup));
    $yes('the body carries the current page object', $hit !== null && str_contains($hit->body, '"component":"Site\/Projects\/Show"'));
    $yes('the body is marked for hydration', $hit !== null && str_contains($hit->body, 'data-server-rendered="true" id="app"'));
    $yes('the head is the server-rendered head', $hit !== null && str_contains($hit->head, '<title data-inertia>Check me | Gemcon City</title>') && str_contains($hit->head, 'application/ld+json'));

    $cookie = $page;
    $cookie['props']['ui']['consent'] = ['version' => 1, 'analytics' => true, 'marketing' => true];
    $yes('a visitor with a cookie choice still gets it', $gateway->dispatch($cookie, Request::create('/projects/check-me')) !== null);

    $changed = $page;
    $changed['props']['project']['name'] = 'Gemcon Lakeview Renamed';
    $stale = Request::create('/projects/check-me');
    $say('a changed page is not served (AC-REN-02)', $gateway->dispatch($changed, $stale), null);
    $say('…and is marked as a miss', $stale->attributes->get(SnapshotGateway::MISS_ATTRIBUTE), '/projects/check-me');

    $other = $page;
    $other['url'] = '/projects/never-rendered';
    $say('an address with no snapshot is not served', $gateway->dispatch($other, Request::create('/projects/never-rendered')), null);
    $say('a POST is never served from a snapshot', $gateway->dispatch($page, Request::create('/projects/check-me', 'POST')), null);

    $tracked = $page;
    $tracked['url'] = '/projects/check-me?utm_source=newsletter';
    $yes('a tracking parameter still finds the snapshot', $gateway->dispatch($tracked, Request::create('/projects/check-me?utm_source=newsletter')) !== null);

    config(['inertia.ssr.enabled' => true]);
    $say('live SSR on: the snapshot gateway steps aside', SnapshotGateway::active(), false);
    config(['inertia.ssr.enabled' => false]);

    echo "-- 6. misses (SEO-REN-06)\n";
    $record = app(RecordSnapshotMiss::class);
    $record->handle('/projects/miss-me');
    $record->handle('/projects/miss-me');
    $say('a repeated address is one row with a count', SnapshotMiss::query()->where('url', '/projects/miss-me')->value('misses'), 2);
    $store->handle('/projects/check-me', json_encode($page), $body);
    $record->handle('/projects/check-me');
    $store->handle('/projects/check-me', json_encode($page), $body);
    $say('a fresh snapshot clears the miss', SnapshotMiss::query()->where('url', '/projects/check-me')->count(), 0);

    echo "-- 7. which addresses a change touches (SEO-REN-04)\n";
    $project = Project::query()->published()->with('location')->first();

    if ($project !== null) {
        $paths = SnapshotUrls::affectedBy($project);
        $yes('the project page', in_array('/projects/'.$project->slug, $paths, true));
        $yes('the listing and the home page', in_array('/projects', $paths, true) && in_array('/', $paths, true));
        $yes('its type and status landing pages', in_array('/projects/type/'.str_replace('_', '-', $project->segment->value), $paths, true) && in_array('/projects/status/'.str_replace('_', '-', $project->lifecycle->value), $paths, true));
        $yes('the page of its area', $project->location === null || in_array('/locations/'.$project->location->slug, $paths, true));
    }

    $yes('the sitemap addresses are the coverage set', in_array('/', SnapshotUrls::published(), true));

    echo "-- 8. debounced render request and the GitHub call (SEO-REN-04)\n";
    config(['snapshots.github_repository' => 'owner/repo', 'snapshots.github_token' => 'ghp_check']);
    Cache::forget(RequestSnapshotRender::PENDING);
    Cache::forget(RequestSnapshotRender::FLAG);
    Queue::fake();

    $request = app(RequestSnapshotRender::class);
    $request->handle(['/projects/a', '/']);
    $request->handle(['/projects/b', '/']);
    Queue::assertPushed(DispatchSnapshotRender::class, 1);
    $yes('a burst queues one dispatch job', true);
    $taken = RequestSnapshotRender::take();
    $say('the addresses are merged without duplicates', $taken, ['all' => false, 'paths' => ['/projects/a', '/', '/projects/b']]);
    $say('taking clears them', RequestSnapshotRender::take(), ['all' => false, 'paths' => []]);

    Cache::forget(RequestSnapshotRender::FLAG);
    $request->handle(null);
    $say('"everything" is remembered', RequestSnapshotRender::take()['all'], true);
    Cache::forget(RequestSnapshotRender::FLAG);

    config(['snapshots.github_token' => null]);
    Queue::fake();
    $request->handle(['/x']);
    Queue::assertNothingPushed();
    $yes('without the GitHub connection nothing is queued', true);
    config(['snapshots.github_token' => 'ghp_check']);

    Http::swap(new Factory);
    Http::fake(['api.github.com/*' => Http::response('', 204)]);
    $trigger = app(TriggerSnapshotRender::class);
    $result = $trigger->handle(['/projects/a']);
    $say('GitHub 204 is ok', $result['ok'], true);
    Http::assertSent(fn ($sent): bool => $sent->url() === 'https://api.github.com/repos/owner/repo/dispatches'
        && $sent['event_type'] === 'render-snapshots'
        && $sent['client_payload']['urls'] === ['/projects/a']
        && $sent->hasHeader('Authorization', 'Bearer ghp_check'));
    $yes('the dispatch names the event, the paths and the token', true);

    Http::swap(new Factory);
    Http::fake(['api.github.com/*' => Http::response('', 204)]);
    $trigger->handle(array_map(fn (int $i): string => "/projects/p{$i}", range(1, 250)));
    Http::assertSentCount(3);
    $yes('250 paths go out as 3 events of at most 100', true);

    Http::swap(new Factory);
    Http::fake(['api.github.com/*' => Http::response('', 204)]);
    $trigger->handle();
    Http::assertSent(fn ($sent): bool => $sent['client_payload']['urls'] === []);
    $yes('no list means "render everything" (empty urls)', true);

    Http::swap(new Factory);
    Http::fake(['api.github.com/*' => Http::response('{}', 404)]);
    $say('GitHub 404 says what to check', str_contains($trigger->handle(['/x'])['message'], 'GITHUB_REPOSITORY'), true);
    Http::swap(new Factory);
    Http::fake(['api.github.com/*' => Http::response('{}', 403)]);
    $say('GitHub 403 says what to check', str_contains($trigger->handle(['/x'])['message'], 'GITHUB_DISPATCH_TOKEN'), true);
    config(['snapshots.github_repository' => null]);
    $say('no connection is a clear message, not a crash', $trigger->handle(['/x'])['ok'], false);

    echo "-- 9. purge (SEO-REN-05)\n";
    $current = AssetVersion::current();
    $stamp = now()->subDays(8);
    foreach ([['/purge/old-build', 'old:app', $stamp], ['/purge/old-build-recent', 'old:app', now()->subDay()], ['/purge/current', $current, now()->subDays(9)], ['/purge/abandoned', $current, now()->subDays(31)]] as [$url, $version, $at]) {
        SsrSnapshot::query()->create(['url_hash' => SnapshotUrl::hash($url), 'url' => $url, 'props_hash' => str_repeat('a', 64), 'asset_version' => $version, 'body' => 'x', 'rendered_at' => $at]);
    }
    SnapshotMiss::query()->create(['url_hash' => SnapshotUrl::hash('/purge/miss'), 'url' => '/purge/miss', 'misses' => 1, 'first_missed_at' => now()->subDays(8), 'last_missed_at' => now()->subDays(8)]);

    $result = app(PurgeSnapshots::class)->handle();
    $left = SsrSnapshot::query()->where('url', 'like', '/purge/%')->pluck('url')->sort()->values()->all();
    $say('only old builds past 7 days and abandoned pages go', $left, ['/purge/current', '/purge/old-build-recent']);
    $say('the old miss count goes', SnapshotMiss::query()->where('url', '/purge/miss')->count(), 0);
    $yes('the purge reports what it removed', $result['other_version'] >= 1 && $result['unrendered'] >= 1 && $result['misses'] >= 1);
} finally {
    DB::rollBack();
    Cache::forget(RequestSnapshotRender::PENDING);
    Cache::forget(RequestSnapshotRender::FLAG);
}

echo "done\n";
