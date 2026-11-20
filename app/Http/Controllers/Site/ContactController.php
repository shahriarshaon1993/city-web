<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Queries\Site\SocialContent;
use App\Support\Blocks\BlockEnvelope;
use App\Support\Forms\FormOptions;
use App\Support\Seo\Breadcrumbs;
use App\Support\Seo\JsonLd\SiteNodes;
use App\Support\Seo\SeoData;
use App\Support\Settings\Settings;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * PG-17 `/contact` (LAY-CONTACT): the contact form, the contact card and the
 * offices. `?project={slug}&type=site_visit|brochure_download` is where the
 * project page's panel links without JavaScript (DEC-56): it prefills the
 * project and the "Sales" subject. `?subject=` preselects a subject.
 */
class ContactController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $copy = Settings::group('contact_page');
        $slug = $request->query('project');
        $row = is_string($slug) ? Project::query()->published()->where('slug', $slug)->first(['slug', 'name']) : null;

        $subject = $request->query('subject');
        $subject = is_string($subject) && in_array($subject, FormOptions::values('subject'), true)
            ? $subject
            : ($row !== null || in_array($request->query('type'), ['site_visit', 'brochure_download'], true) ? 'sales' : null);

        return Inertia::render('Site/Contact', [
            'header' => BlockEnvelope::make(1, 'page_header', [
                'title' => $copy['title'],
                'intro' => $copy['intro'],
                'image' => null,
                'breadcrumbs' => Breadcrumbs::to($copy['title']),
            ]),
            'offices' => BlockEnvelope::make(2, 'offices', [
                'heading' => $copy['offices_heading'],
                'offices' => SocialContent::offices(),
            ], background: 'muted', spacing: 'lg'),
            'copy' => [
                'form_heading' => $copy['form_heading'],
                'form_intro' => $copy['form_intro'],
                'details_heading' => $copy['details_heading'],
                'social_heading' => $copy['social_heading'],
                'whatsapp_text' => $row === null
                    ? $copy['whatsapp_text']
                    : str_replace('{project}', $row->name, $copy['whatsapp_text_project']),
            ],
            'project' => $row === null ? null : ['slug' => $row->slug, 'name' => $row->name],
            'subject' => $subject,
            // SEO-SD-003 / SEO-SD-004: the company, one RealEstateAgent per office and the breadcrumb.
            'seo' => SeoData::page($copy['title'], $copy['description'])
                ->breadcrumbs(Breadcrumbs::to($copy['title']))
                ->schema(...SiteNodes::offices())
                ->toArray($request),
        ]);
    }
}
