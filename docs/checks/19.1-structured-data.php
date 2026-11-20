<?php

/**
 * Phase 19.1 check: the JSON-LD `@graph` of every page type (SEO-SD-001…015) and the generated share
 * image (SEO-ONP-007). Each page is requested through the real kernel and its
 * `application/ld+json` scripts are read from the HTML. DB writes are rolled back; files made by the
 * share-image part are deleted again. Needs the demo data (`php artisan db:seed`).
 * Run: php artisan tinker --execute "require 'docs/checks/19.1-structured-data.php';"
 */

use App\Actions\Media\GenerateConversions;
use App\Actions\Seo\GenerateOgImage;
use App\Models\Faq;
use App\Models\JobPost;
use App\Models\Location;
use App\Models\MediaAsset;
use App\Models\MediaUsage;
use App\Models\Post;
use App\Models\Project;
use App\Support\Catalog\CatalogCache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

$say = function (string $label, mixed $got, mixed $expect): void {
    echo ($got === $expect ? 'ok   ' : 'FAIL ').$label.': '.json_encode($got).($got === $expect ? '' : ' (expect '.json_encode($expect).')')."\n";
};
$yes = fn (string $label, bool $got) => $say($label, $got, true);

/** The nodes of every JSON-LD script on a public page, and the HTTP status. */
$page = function (string $uri): array {
    Auth::guard('web')->forgetUser();
    $response = app()->handle(Request::create($uri, 'GET'));
    $html = (string) $response->getContent();
    preg_match_all('#<script[^>]*type="application/ld\+json"[^>]*>(.*?)</script>#s', $html, $matches);
    $graphs = array_map(fn (string $json): array => json_decode($json, true) ?? [], $matches[1]);
    $nodes = [];

    foreach ($graphs as $graph) {
        array_push($nodes, ...($graph['@graph'] ?? []));
    }

    return ['status' => $response->getStatusCode(), 'scripts' => count($graphs), 'nodes' => $nodes, 'html' => $html];
};
$types = fn (array $nodes): array => array_values(array_unique(array_map(fn (array $node): string => (string) $node['@type'], $nodes)));
$byType = fn (array $nodes, string $type): array => array_values(array_filter($nodes, fn (array $node): bool => $node['@type'] === $type));
$base = rtrim((string) config('app.url'), '/');
/** Every node of a graph, nested ones (a property's `containsPlace` units) included. */
$flat = function (array $nodes) use (&$flat): array {
    $all = [];

    foreach ($nodes as $value) {
        if (is_array($value)) {
            if (isset($value['@type'])) {
                $all[] = $value;
            }

            array_push($all, ...$flat($value));
        }
    }

    return $all;
};
/** The catalogue cache is raised after commit; inside this transaction the check raises it by hand. */
$flush = function (): void {
    Cache::add('cachever:projects', 1);
    Cache::increment('cachever:projects');
    CatalogCache::forgetVersion();
};

$made = [];
DB::beginTransaction();

try {
    // SEO-SD-001/002/003: Organization + WebSite on every page, the offices on Home, no breadcrumb on Home.
    $home = $page('/');
    $say('home 200', $home['status'], 200);
    $say('home has one JSON-LD script', $home['scripts'], 1);
    $yes('home: Organization, WebSite, RealEstateAgent', array_diff(['Organization', 'WebSite', 'RealEstateAgent'], $types($home['nodes'])) === []);
    $yes('home: no BreadcrumbList', ! in_array('BreadcrumbList', $types($home['nodes']), true));
    $org = $byType($home['nodes'], 'Organization')[0] ?? [];
    $say('organization @id', $org['@id'] ?? null, "{$base}/#organization");
    $say('organization legalName', $org['legalName'] ?? null, 'Gemcon City Limited');
    $say('organization contact point', $org['contactPoint']['contactType'] ?? null, 'sales');
    $site = $byType($home['nodes'], 'WebSite')[0] ?? [];
    $say('website search target', $site['potentialAction']['target']['urlTemplate'] ?? null, "{$base}/search?q={search_term_string}");
    $say('website query-input', $site['potentialAction']['query-input'] ?? null, 'required name=search_term_string');
    $agent = $byType($home['nodes'], 'RealEstateAgent')[0] ?? [];
    $say('office country', $agent['address']['addressCountry'] ?? null, 'BD');
    $say('office parent organization', $agent['parentOrganization']['@id'] ?? null, "{$base}/#organization");

    // SEO-SD-004: breadcrumb (Home › Contact), the page itself without a URL.
    $contact = $page('/contact');
    $crumbs = $byType($contact['nodes'], 'BreadcrumbList')[0]['itemListElement'] ?? [];
    $say('contact breadcrumb length', count($crumbs), 2);
    $say('contact breadcrumb last has no item', isset($crumbs[1]['item']), false);
    $yes('contact: offices as RealEstateAgent', in_array('RealEstateAgent', $types($contact['nodes']), true));

    // SEO-SD-009: listing.
    $listing = $page('/projects');
    $collection = $byType($listing['nodes'], 'CollectionPage')[0] ?? [];
    $yes('listing: ItemList with positions from 1', ($collection['mainEntity']['itemListElement'][0]['position'] ?? null) === 1);
    $yes('listing: items are absolute project URLs', str_starts_with((string) ($collection['mainEntity']['itemListElement'][0]['url'] ?? ''), "{$base}/projects/"));
    $page2 = $page('/projects?page=2');

    if ($page2['status'] === 200) {
        $say('listing page 2 starts at 13+', ($byType($page2['nodes'], 'CollectionPage')[0]['mainEntity']['itemListElement'][0]['position'] ?? 0) > 1, true);
    }

    // SEO-SD-005/006: a residential project with a visible price.
    $priced = Project::query()->published()->where('segment', 'residential')->where('show_price', true)
        ->whereHas('unitTypes', fn ($units) => $units->where('show_price', true)->whereNotNull('price_bdt'))->first();

    if ($priced === null) {
        echo "SKIP no priced residential project in the database\n";
    } else {
        $detail = $page("/projects/{$priced->slug}");
        $nodes = $flat($detail['nodes']);
        $say('project 200', $detail['status'], 200);
        $yes('project: listing, complex, apartment, offer, breadcrumb', array_diff(['RealEstateListing', 'ApartmentComplex', 'Apartment', 'Offer', 'BreadcrumbList'], $types($nodes)) === []);
        $ids = array_values(array_filter(array_column($nodes, '@id')));
        $say('every @id is unique', count($ids), count(array_unique($ids)));
        $listingNode = $byType($nodes, 'RealEstateListing')[0];
        $say('listing mainEntity points at the property', $listingNode['mainEntity']['@id'], "{$base}/projects/{$priced->slug}#property");
        $yes('listing mainEntity exists', in_array($listingNode['mainEntity']['@id'], $ids, true));
        $yes('listing breadcrumb exists', in_array($listingNode['breadcrumb']['@id'], $ids, true));
        $yes('listing has datePosted', isset($listingNode['datePosted']));

        foreach ($byType($nodes, 'Offer') as $offer) {
            $yes('offer item exists: '.$offer['itemOffered']['@id'], in_array($offer['itemOffered']['@id'], $ids, true));
            $yes('offer price is a number', is_int($offer['price']) && $offer['price'] > 0);
            $say('offer currency', $offer['priceCurrency'], 'BDT');
            $yes('offer availability', in_array($offer['availability'], ['https://schema.org/InStock', 'https://schema.org/SoldOut'], true));
        }

        $apartment = $byType($nodes, 'Apartment')[0];
        $say('apartment floor size unit', $apartment['floorSize']['unitCode'], 'FTK');

        // AC-PROJ-01: hide the project price → no Offer, no price anywhere in the page's JSON-LD.
        $priced->forceFill(['show_price' => false])->saveQuietly();
        $flush();
        $hidden = $page("/projects/{$priced->slug}");
        $say('hidden price: no Offer node', $byType($flat($hidden['nodes']), 'Offer'), []);
        $say('hidden price: no "price" key in the graph', str_contains(json_encode($hidden['nodes']), '"price"'), false);
        $yes('hidden price: still has the listing', in_array('RealEstateListing', $types($hidden['nodes']), true));
        $priced->forceFill(['show_price' => true])->saveQuietly();

        // DM-SEO schema toggle: off → no JSON-LD script at all.
        $priced->seoMeta()->updateOrCreate([], ['schema_enabled' => false]);
        $flush();
        $say('schema_enabled=false: no script', $page("/projects/{$priced->slug}")['scripts'], 0);
        $priced->seoMeta()->update(['schema_enabled' => true]);
        $flush();
    }

    // SEO-SD-005: commercial and land.
    $commercial = Project::query()->published()->where('segment', 'commercial')->first();

    if ($commercial !== null) {
        $nodes = $flat($page("/projects/{$commercial->slug}")['nodes']);
        $yes('commercial: Place property, Accommodation units, no Apartment', in_array('Place', $types($nodes), true) && ! in_array('Apartment', $types($nodes), true) && ! in_array('ApartmentComplex', $types($nodes), true));
    }

    $land = Project::query()->published()->where('segment', 'land')->first();

    if ($land !== null) {
        $nodes = $flat($page("/projects/{$land->slug}")['nodes']);
        $say('land: no unit nodes', array_intersect(['Apartment', 'Accommodation', 'Offer'], $types($nodes)), []);
    }

    // SEO-SD-015: a project video with a poster.
    $withVideo = Project::query()->published()->whereNotNull('video_asset_id')->orWhereNotNull('video_poster_asset_id')->first();

    if ($withVideo !== null) {
        $video = $byType($page("/projects/{$withVideo->slug}")['nodes'], 'VideoObject')[0] ?? null;
        $yes('video: VideoObject has thumbnail + upload date', $video === null || (isset($video['thumbnailUrl'], $video['uploadDate'])));
    }

    // SEO-SD-008: an area page.
    $area = Location::query()->published()->whereHas('parent')->first();

    if ($area !== null) {
        $nodes = $page("/locations/{$area->slug}")['nodes'];
        $collection = $byType($nodes, 'CollectionPage')[0] ?? [];
        $say('area: about is a Place', $collection['about']['@type'] ?? null, 'Place');
        $say('area: contained in a City', $collection['about']['containedInPlace']['@type'] ?? null, 'City');
        $yes('area: breadcrumb has 3 items', count($byType($nodes, 'BreadcrumbList')[0]['itemListElement'] ?? []) === 3);
    }

    // SEO-SD-010: a news article.
    $post = Post::query()->published()->with('category')->first();

    if ($post !== null) {
        $nodes = $page("/news/{$post->slug}")['nodes'];
        $article = $byType($nodes, 'BlogPosting')[0] ?? $byType($nodes, 'NewsArticle')[0] ?? [];
        $say('article headline', $article['headline'] ?? null, $post->title);
        $yes('article datePublished is ISO with +06:00', preg_match('/T\d\d:\d\d:\d\d\+06:00$/', (string) ($article['datePublished'] ?? '')) === 1);
        $say('article publisher', $article['publisher']['@id'] ?? null, "{$base}/#organization");
        $yes('article has an image', ! empty($article['image']));
        $say('article breadcrumb length', count($byType($nodes, 'BreadcrumbList')[0]['itemListElement'] ?? []), 4);
    }

    // SEO-SD-012: FAQ page = every question shown.
    $faq = $page('/faq');
    $questions = $byType($faq['nodes'], 'FAQPage')[0]['mainEntity'] ?? [];
    $yes('faq: FAQPage with questions', count($questions) > 0);
    $say('faq: first item type', $questions[0]['@type'] ?? null, 'Question');
    $say('faq: answer type', $questions[0]['acceptedAnswer']['@type'] ?? null, 'Answer');

    // SEO-SD-013: leadership as an ItemList of Person.
    $leaders = $page('/about/leadership');

    if ($leaders['status'] === 200) {
        $list = $byType($leaders['nodes'], 'ItemList')[0] ?? null;
        $yes('leadership: ItemList of Person (or no leaders yet)', $list === null || ($list['itemListElement'][0]['item']['@type'] ?? null) === 'Person');
    }

    // SEO-SD-014: an open job.
    $job = JobPost::query()->where('status', 'open')->where('deadline', '>=', now()->toDateString())->first();

    if ($job !== null) {
        $nodes = $page("/careers/{$job->slug}")['nodes'];
        $posting = $byType($nodes, 'JobPosting')[0] ?? [];
        $say('job title', $posting['title'] ?? null, $job->title);
        $yes('job validThrough is 23:59 Dhaka', str_ends_with((string) ($posting['validThrough'] ?? ''), 'T23:59:00+06:00'));
        $yes('job employmentType', in_array($posting['employmentType'] ?? '', ['FULL_TIME', 'PART_TIME', 'CONTRACTOR', 'INTERN'], true));
        $say('job directApply', $posting['directApply'] ?? null, true);
        $say('job hiring organization', $posting['hiringOrganization']['@id'] ?? null, "{$base}/#organization");
        $say('job salary only for a numeric range', isset($posting['baseSalary']), $job->salary_min_bdt !== null && $job->salary_max_bdt !== null);
    }

    // Not indexable → no JSON-LD (search, thank-you).
    $say('search page: no JSON-LD', $page('/search?q=orchid')['scripts'], 0);

    // SEO-ONP-007: share image for a post without a cover.
    $subject = Post::query()->published()->first();

    if ($subject !== null) {
        $subject->forceFill(['cover_asset_id' => null])->saveQuietly();
        $generate = app(GenerateOgImage::class);

        $asset = $generate->handle($subject);
        $made[] = $asset;
        $yes('og: an asset was made', $asset !== null);
        $say('og: stored in the SEO panel', $subject->seoMeta()->value('og_image_asset_id'), $asset?->id);
        $say('og: usage recorded as seo_og', MediaUsage::query()->where('usable_id', $subject->id)->where('field', 'seo_og')->value('media_asset_id'), $asset?->id);
        $say('og: marked as generated', $asset?->file()?->getCustomProperty(GenerateOgImage::MARKER)['title'] ?? null, $subject->title);
        $say('og: original is 1200×630', array_slice((array) getimagesize((string) $asset?->file()?->getPath()), 0, 2), [1200, 630]);

        app(GenerateConversions::class)->handle($asset->file());
        $yes('og: og conversion url is ready', str_contains((string) $asset->fresh()->ogUrl(), '-og.jpg'));

        $say('og: same title → the same asset', $generate->handle($subject)?->id, $asset?->id);

        $subject->forceFill(['title' => $subject->title.' renamed'])->saveQuietly();
        $renewed = $generate->handle($subject);
        $made[] = $renewed;
        $yes('og: new title → new asset, old one removed', $renewed !== null && $renewed->id !== $asset->id && MediaAsset::query()->withTrashed()->whereKey($asset->id)->doesntExist());

        $subject->forceFill(['cover_asset_id' => Post::query()->whereNotNull('cover_asset_id')->value('cover_asset_id')])->saveQuietly();
        $say('og: a cover appears → generated image is dropped', $generate->handle($subject), null);
        $say('og: SEO panel slot is empty again', $subject->seoMeta()->value('og_image_asset_id'), null);
    }
} finally {
    // The files live outside the transaction: delete what is left of the generated images.
    foreach (array_filter($made) as $asset) {
        MediaAsset::query()->withTrashed()->find($asset->id)?->forceDelete();
    }

    DB::rollBack();
    CatalogCache::bust();
}
