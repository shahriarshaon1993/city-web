<?php

namespace App\Support\Catalog;

use App\Enums\ProgressStage;
use App\Support\Blocks\BlockEnvelope;
use App\Support\Settings\PageCopy;
use App\Support\Settings\Settings;

/**
 * Template copy of the project and location pages (PG-04, PG-05/06): section headings, tab labels,
 * enquiry texts. The prose (intros, descriptions, enquiry promises, empty states, the closing CTA) is read from
 * Settings → Page copy (CMS-000); section headings and tab names are fixed labels (CMS-000a).
 * `{project}`, `{area}`, `{city}`, `{segment}` and `{count}` are replaced by the pages.
 */
final class CatalogCopy
{
    /** The text shown instead of a hidden price (Settings → Page copy). */
    public static function priceOnRequest(): string
    {
        return PageCopy::get('project_price_on_request');
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function progressStages(): array
    {
        return array_map(
            fn (ProgressStage $stage): array => ['value' => $stage->value, 'label' => $stage->label()],
            ProgressStage::cases(),
        );
    }

    /**
     * ProjectCopy of types/project.ts.
     *
     * @return array<string, mixed>
     */
    public static function project(): array
    {
        return [
            'overview_heading' => 'Overview',
            'overview_tab' => 'Overview',
            'facts_heading' => 'At a glance',
            'facts_tab' => 'At a glance',
            'amenities_heading' => 'Amenities',
            'amenities_tab' => 'Amenities',
            'units_heading' => 'Unit types and floor plans',
            'units_tab' => 'Plans',
            'gallery_heading' => 'Gallery',
            'gallery_tab' => 'Gallery',
            'price_from_label' => 'Starting from',
            'video_heading' => 'Video and virtual tour',
            'video_tab' => 'Video',
            'tour_label' => 'Take the virtual tour',
            'team_heading' => 'Design team',
            'progress_heading' => 'Construction progress',
            'progress_tab' => 'Progress',
            'progress_timeline_heading' => 'All updates',
            'location_heading' => 'Location',
            'location_tab' => 'Location',
            'nearby_heading' => 'Nearby',
            'documents_heading' => 'Brochure and documents',
            'documents_tab' => 'Documents',
            'faq_heading' => 'Questions and answers',
            'similar_heading' => 'Similar projects',
            'price_on_request' => self::priceOnRequest(),
            'sales_name' => PageCopy::get('project_sales_name'),
            'enquire_title' => PageCopy::get('project_enquire_title'),
            'enquire_text' => PageCopy::get('project_enquire_text'),
            'visit_title' => PageCopy::get('project_visit_title'),
            'visit_text' => PageCopy::get('project_visit_text'),
            'brochure_title' => PageCopy::get('project_brochure_title'),
            'brochure_text' => PageCopy::get('project_brochure_text'),
            'dialog_alternative' => PageCopy::get('project_dialog_alternative'),
            'progress_stages' => self::progressStages(),
        ];
    }

    /**
     * PG-05/PG-06 copy.
     *
     * @return array<string, string>
     */
    public static function locations(): array
    {
        return [
            'directory_title' => PageCopy::get('locations_title'),
            'directory_intro' => PageCopy::get('locations_intro'),
            'directory_description' => PageCopy::get('locations_description'),
            'area_title' => PageCopy::get('area_title'),
            'segment_title' => PageCopy::get('area_segment_title'),
            'segment_template' => '<p>'.e(PageCopy::get('area_segment_text')).'</p>',
            'facts_heading' => 'At a glance',
            'projects_heading' => 'Projects in {area}',
            'map_heading' => '{area} on the map',
            'nearby_heading' => 'Nearby areas',
            'faq_heading' => 'Questions about {area}',
            'empty_title' => PageCopy::get('area_empty_title'),
            'empty_body' => PageCopy::get('area_empty_body'),
            'newest_heading' => 'Newest projects',
            'no_projects' => 'No projects yet',
        ];
    }

    /** Mega menu `auto:segments` descriptions, reused by the segment tiles. */
    public const array SEGMENT_DESCRIPTIONS = [
        'residential' => 'Apartments for families',
        'commercial' => 'Offices and retail spaces',
        'mixed_use' => 'Homes above shops and offices',
        'land' => 'Plots with clear titles',
    ];

    /**
     * PG-02 / PG-03 copy: the listing's own title and description and the section copy. The facet
     * landing pages (DM-FACET) carry their own text in the admin.
     *
     * @return array{listing: array{title: string, intro: string|null, description: string}, copy: array<string, string>}
     */
    public static function listing(): array
    {
        return [
            'listing' => [
                'title' => PageCopy::get('listing_title'),
                'intro' => PageCopy::optional('listing_intro'),
                'description' => PageCopy::get('listing_description'),
            ],
            'copy' => [
                'empty_title' => PageCopy::get('listing_empty_title'),
                'empty_body' => PageCopy::get('listing_empty_body'),
                'newest_heading' => 'Newest projects',
                'locations_heading' => 'Explore by area',
                'faq_heading' => 'Frequently asked questions',
            ],
        ];
    }

    /**
     * The closing CTA band of the project and location pages (PG-02 "CTA band", CMP-BLK-CTA).
     *
     * @return array<string, mixed>
     */
    public static function listingCta(): array
    {
        return BlockEnvelope::make(900, 'cta_band', [
            'heading' => PageCopy::get('cta_heading'),
            'text' => PageCopy::get('cta_text'),
            'primary_cta' => ['label' => PageCopy::get('cta_primary_label'), 'url' => '/contact', 'new_tab' => false],
            'secondary_cta' => ['label' => PageCopy::get('cta_secondary_label'), 'url' => 'tel:'.Settings::get('contact', 'hotline'), 'new_tab' => false],
            'style' => 'gradient',
            'image' => null,
        ], background: 'dark', spacing: 'lg');
    }
}
