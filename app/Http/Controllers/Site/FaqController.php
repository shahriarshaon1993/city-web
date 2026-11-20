<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Queries\Site\FaqContent;
use App\Support\Seo\JsonLd\FaqNode;
use App\Support\Seo\SeoData;
use App\Support\Site\FaqPageCopy;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * PG-18 `/faq` (LAY-FAQ): every published FAQ with `faq` in show_on, grouped by
 * category (FR-SOC-003). Topic tabs and the search box filter in the
 * browser; without JavaScript every group is shown and the topics are jump
 * links (owner 8.2). SEO-SD-012: the FAQPage JSON-LD of the questions shown.
 */
class FaqController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $copy = FaqPageCopy::copy();
        $items = FaqContent::page();

        return Inertia::render('Site/Faq', [
            'faq' => [
                'categories' => FaqContent::categories(),
                'items' => $items,
            ],
            'cta' => FaqPageCopy::cta(),
            'copy' => $copy,
            // SEO-SD-012 / SEO-SD-004
            'seo' => SeoData::page($copy['title'], $copy['description'])
                ->breadcrumbs($copy['breadcrumbs'])
                ->schema(FaqNode::make($items))
                ->toArray($request),
        ]);
    }
}
