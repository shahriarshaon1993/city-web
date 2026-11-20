<?php

/**
 * Phase 19.2 check: the sitemap files (SEO-TEC-011/012) against the tables, the debounce, and the
 * "leaves at once" rule. Needs the demo data (`php artisan db:seed`) and a writable `public/`.
 * Part 3 really unpublishes a project and puts it back with plain queries (no model events); the
 * sitemap files are rebuilt at the end either way.
 * Run: php artisan tinker --execute "require 'docs/checks/19.2-sitemaps.php';"
 */

use App\Actions\Publishing\UnpublishEntity;
use App\Actions\Seo\GenerateSitemaps;
use App\Actions\Seo\RequestSitemapRefresh;
use App\Enums\SitemapSection;
use App\Jobs\RefreshSitemaps;
use App\Models\JobPost;
use App\Models\Location;
use App\Models\Project;
use App\Models\User;
use App\Support\Seo\LocationMeta;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

$say = function (string $label, mixed $got, mixed $expect): void {
    echo ($got === $expect ? 'ok   ' : 'FAIL ').$label.': '.json_encode($got).($got === $expect ? '' : ' (expect '.json_encode($expect).')')."\n";
};
$yes = fn (string $label, bool $got) => $say($label, $got, true);

/** The `<loc>` paths of one file. */
$paths = function (string $file): array {
    preg_match_all('#<url>\s*<loc>(.*?)</loc>#s', (string) file_get_contents(public_path($file)), $m);

    return array_map(fn (string $url): string => (string) parse_url($url, PHP_URL_PATH), $m[1]);
};

$generate = app(GenerateSitemaps::class);
$counts = $generate->handle();

echo "-- 1. files\n";
$yes('index exists', is_file(public_path('sitemap.xml')));
$say('index lists six sitemaps', substr_count((string) file_get_contents(public_path('sitemap.xml')), '<sitemap>'), 6);
$say('counts match the files', array_map(fn (SitemapSection $s): int => count($paths('sitemaps/'.$s->file())), SitemapSection::cases()), array_values($counts));

echo "-- 2. what is listed\n";
$projects = $paths('sitemaps/projects.xml');
$published = Project::query()->published()->count();
$say('projects.xml = /projects + published projects (minus noindex/canonical overrides)', count($projects) <= $published + 1, true);
$draft = Project::query()->where('publish_status', '!=', 'published')->first();
$yes('a draft/archived project is absent', $draft === null || ! in_array('/projects/'.$draft->slug, $projects, true));

$locations = $paths('sitemaps/locations.xml');
foreach (Location::query()->areas()->published()->get() as $area) {
    $total = Project::query()->published()->where('location_id', $area->id)->count();
    $should = LocationMeta::areaIndexable($total, (string) $area->intro);
    $listed = in_array('/locations/'.$area->slug, $locations, true);
    $say("area {$area->slug}: ".($should ? 'indexable' : 'thin or empty').' → '.($should ? 'listed' : 'absent'), $listed, $should && ($area->seoMeta === null || $area->seoMeta->robots === 'index,follow'));
}

$jobs = $paths('sitemaps/careers.xml');
$closed = JobPost::query()->where('status', '!=', 'open')->first();
$yes('a closed or draft job is absent', $closed === null || ! in_array($closed->path(), $jobs, true));
$yes('search, shortlist and thank-you pages never listed', collect(SitemapSection::cases())->every(fn (SitemapSection $s): bool => collect($paths('sitemaps/'.$s->file()))->every(fn (string $p): bool => ! str_starts_with($p, '/search') && ! str_starts_with($p, '/shortlist') && ! str_starts_with($p, '/thank-you') && ! str_starts_with($p, '/admin'))));
$yes('project entries carry images', str_contains((string) file_get_contents(public_path('sitemaps/projects.xml')), '<image:loc>'));

echo "-- 3. debounce (2 minutes, one job per burst)\n";
Cache::forget(RequestSitemapRefresh::FLAG);
Queue::fake();
app(RequestSitemapRefresh::class)->handle();
app(RequestSitemapRefresh::class)->handle();
app(RequestSitemapRefresh::class)->handle();
Queue::assertPushed(RefreshSitemaps::class, 1);
$yes('three publishes queue one delayed rebuild', true);
Cache::forget(RequestSitemapRefresh::FLAG);

echo "-- 4. leaving the site is immediate (SEO-TEC-012)\n";
$project = Project::query()->published()->whereDoesntHave('seoMeta')->first();

if ($project === null) {
    echo "skip no published project without an SEO row\n";
} else {
    $path = '/projects/'.$project->slug;
    $original = DB::table('projects')->where('id', $project->id)->first(['publish_status', 'updated_at']);
    $actor = User::query()->first();

    try {
        $yes('listed before', in_array($path, $paths('sitemaps/projects.xml'), true));
        app(UnpublishEntity::class)->handle($actor, $project);
        $yes('gone from projects.xml straight after unpublish', ! in_array($path, $paths('sitemaps/projects.xml'), true));
    } finally {
        DB::table('projects')->where('id', $project->id)->update(['publish_status' => $original->publish_status, 'updated_at' => $original->updated_at]);
        $generate->handle();
    }

    $yes('back after it is restored and rebuilt', in_array($path, $paths('sitemaps/projects.xml'), true));
}

echo "-- 5. fallback route builds a missing file\n";
@unlink(public_path('sitemaps/news.xml'));
$response = app()->handle(Illuminate\Http\Request::create('/sitemaps/news.xml', 'GET'));
$say('GET /sitemaps/news.xml', $response->getStatusCode(), 200);
$yes('file written again', is_file(public_path('sitemaps/news.xml')));
