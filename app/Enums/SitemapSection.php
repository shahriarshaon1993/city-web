<?php

namespace App\Enums;

/** SEO-TEC-011: the six sitemap files listed by `/sitemap.xml`. */
enum SitemapSection: string implements Labelled
{
    case Pages = 'pages';
    case Projects = 'projects';
    case Locations = 'locations';
    case Facets = 'facets';
    case News = 'news';
    case Careers = 'careers';

    public function label(): string
    {
        return match ($this) {
            self::Pages => 'Pages',
            self::Projects => 'Projects',
            self::Locations => 'Locations',
            self::Facets => 'Project categories',
            self::News => 'News',
            self::Careers => 'Careers',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Pages => 'Home, about, services, legal and custom pages, FAQ and contact.',
            self::Projects => 'The projects page and every published project, with photos.',
            self::Locations => 'The locations page, areas that are ready to be found, and area pages by project type.',
            self::Facets => 'Project type and project status landing pages that have projects.',
            self::News => 'The news page, categories, tags with enough posts, and published articles.',
            self::Careers => 'The careers page and roles that are open for applications.',
        };
    }

    /** The file name under `public/sitemaps/`. */
    public function file(): string
    {
        return $this->value.'.xml';
    }
}
