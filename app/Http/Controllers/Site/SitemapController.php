<?php

namespace App\Http\Controllers\Site;

use App\Actions\Seo\GenerateSitemaps;
use App\Enums\SitemapSection;
use App\Http\Controllers\Controller;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * SEO-TEC-011: the web server answers `/sitemap.xml` and `/sitemaps/*.xml` from the static files in
 * `public/`. This is the fallback for a file that does not exist yet (a fresh deploy before the first
 * rebuild): it builds the files once, then serves them.
 */
class SitemapController extends Controller
{
    public function index(GenerateSitemaps $generate): BinaryFileResponse
    {
        return $this->serve($generate, GenerateSitemaps::indexPath());
    }

    public function show(GenerateSitemaps $generate, string $section): BinaryFileResponse
    {
        return $this->serve($generate, GenerateSitemaps::path(SitemapSection::from($section)));
    }

    private function serve(GenerateSitemaps $generate, string $path): BinaryFileResponse
    {
        if (! is_file($path)) {
            $generate->handle();
        }

        abort_unless(is_file($path), 404);

        return response()->file($path, ['Content-Type' => 'application/xml; charset=UTF-8', 'Cache-Control' => 'public, max-age=300']);
    }
}
