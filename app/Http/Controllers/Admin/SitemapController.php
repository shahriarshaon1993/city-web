<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Seo\GenerateSitemaps;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RegenerateSitemapsRequest;
use App\Queries\Admin\SitemapStatus;
use App\Support\Seo\SeoData;
use App\Support\Toasts\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * ADM-SCR-14 Sitemaps tab (SEO-TEC-011): last written, URL counts, and "Regenerate now". `seo.view`
 * reads it, `seo.manage` regenerates.
 */
class SitemapController extends Controller
{
    public function index(Request $request, SitemapStatus $status): Response
    {
        return Inertia::render('admin/Sitemaps', [
            ...$status->handle(),
            'canManage' => $request->user()->can('seo.manage'),
            'siteNoindex' => SeoData::siteNoindex(),
            'environment' => app()->environment(),
            'breadcrumbs' => [
                ['title' => 'SEO', 'href' => null],
                ['title' => 'Sitemaps', 'href' => null],
            ],
        ]);
    }

    public function regenerate(RegenerateSitemapsRequest $request, GenerateSitemaps $generate): RedirectResponse
    {
        try {
            $counts = $generate->handle(actor: $request->user());
        } catch (Throwable $exception) {
            report($exception);

            Toast::error('Could not write the sitemaps. Check that the public folder is writable, then try again.')->flash();

            return back();
        }

        Toast::success('Sitemaps regenerated: '.number_format(array_sum($counts)).' addresses')->flash();

        return back();
    }
}
