<?php

namespace App\Support\Admin;

use App\Models\JobPost;
use App\Models\Lead;
use App\Models\Page;
use App\Models\Post;
use App\Models\Project;
use App\Models\User;
use App\Support\Settings\SettingsRegistry;

/**
 * ADM-SCR-22 / HELP-07: the fixed entries of the command palette: screens (with the words people
 * use for them), actions, and one entry per Settings tab. Everything is cut down to what the user
 * may open, so the palette never offers a door that answers 403.
 *
 * Each entry is `{id, title, hint, href, icon, keywords}`; `keywords` are matched but not shown.
 */
final class CommandCatalog
{
    /** HELP-07: extra words per screen key (the sidebar label and the description are matched too). */
    private const array SYNONYMS = [
        'leads' => 'enquiries enquiry inquiries customers buyers phone calls prospects',
        'subscribers' => 'newsletter email list mailing',
        'media' => 'photos images pictures videos files uploads library',
        'pages' => 'homepage home about legal privacy terms page builder blocks',
        'news' => 'posts articles blog stories',
        'projects' => 'developments properties apartments flats',
        'locations' => 'areas cities neighbourhoods map',
        'redirects' => 'moved urls 301 links',
        'not-found' => '404 missing broken links errors pages',
        'menus' => 'navigation header footer links',
        'careers' => 'jobs vacancies hiring roles',
        'applications' => 'cv resume candidates applicants',
        'settings' => 'company contact logo site configuration preferences',
        'users' => 'team members staff accounts roles permissions invite',
        'activity-log' => 'history audit changes log who changed',
        'recycle-bin' => 'deleted trash restore removed',
        'errors' => 'bugs exceptions problems crash broken',
        'maintenance' => 'cache clear offline down update server health',
        'import' => 'upload csv excel export download bulk',
        'privacy' => 'gdpr erase personal data delete person',
        'sitemaps' => 'seo xml crawl',
        'snapshots' => 'seo pre-render prerender ssr coverage render crawler github',
        'robots' => 'seo crawl search engines',
        'faqs' => 'questions answers help',
        'testimonials' => 'reviews quotes customers feedback',
        'partners' => 'logos clients sponsors',
        'team' => 'staff leadership people profiles',
        'offices' => 'addresses branches contact hours',
    ];

    /**
     * @return list<array{id: string, title: string, hint: string|null, href: string, icon: string, keywords: string}>
     */
    public static function screens(User $user): array
    {
        $entries = [];

        foreach (AdminNavigation::groups() as $group => $items) {
            foreach ($items as $item) {
                if (! $user->canAny($item->permissions)) {
                    continue;
                }

                $entries[] = [
                    'id' => 'screen:'.$item->key,
                    'title' => $item->label,
                    'hint' => $group,
                    'href' => url($item->path),
                    'icon' => $item->icon,
                    'keywords' => trim(self::SYNONYMS[$item->key] ?? '').' '.$item->description,
                ];
            }
        }

        // HELP-07: "homepage → Pages › Home" opens the home page's editor directly.
        if ($user->can('viewAny', Page::class)) {
            $home = Page::query()->where('slug', Page::HOME)->first();

            if ($home !== null && $user->can('view', $home)) {
                $entries[] = [
                    'id' => 'screen:home-page',
                    'title' => 'Home page',
                    'hint' => 'Pages › Home',
                    'href' => route('admin.pages.edit', $home),
                    'icon' => 'layout-template',
                    'keywords' => 'homepage front page landing hero blocks',
                ];
            }
        }

        return $entries;
    }

    /**
     * @return list<array{id: string, title: string, hint: string|null, href: string, icon: string, keywords: string}>
     */
    public static function actions(User $user): array
    {
        $actions = [];
        $add = function (string $id, bool $allowed, string $title, string $href, string $keywords, string $icon = 'plus') use (&$actions): void {
            if ($allowed) {
                $actions[] = ['id' => 'action:'.$id, 'title' => $title, 'hint' => 'Action', 'href' => $href, 'icon' => $icon, 'keywords' => $keywords];
            }
        };

        $add('new-project', $user->can('create', Project::class), 'New project', route('admin.projects.create'), 'add create development');
        $add('new-lead', $user->can('create', Lead::class), 'Add a lead', route('admin.leads.create'), 'add create enquiry customer manual phone call');
        $add('new-post', $user->can('create', Post::class), 'Write a news article', route('admin.news.create'), 'add create post blog');
        $add('new-page', $user->can('create', Page::class), 'New page', route('admin.pages.create'), 'add create');
        $add('new-job', $user->can('create', JobPost::class), 'New job post', route('admin.careers.create'), 'add create vacancy hiring role');
        $add('upload-media', $user->canAny(['media.upload']), 'Upload photos or files', route('admin.media.index'), 'add upload image photo video document', 'upload');
        $add('import-leads', $user->can('import.leads'), 'Import leads from a file', route('admin.import.index'), 'upload csv excel facebook bulk', 'file-up');
        $add('clear-cache', $user->canAny(['maintenance.caches', 'maintenance.manage']), 'Clear the cache', route('admin.maintenance.index'), 'maintenance rebuild stale refresh', 'wrench');
        $add('maintenance-mode', $user->can('maintenance.manage'), 'Switch maintenance mode on', route('admin.maintenance.index'), 'offline down site closed 503', 'wrench');

        return $actions;
    }

    /**
     * One entry per Settings tab the user may open.
     *
     * @return list<array{id: string, title: string, hint: string|null, href: string, icon: string, keywords: string}>
     */
    public static function settings(User $user): array
    {
        return array_map(fn ($group): array => [
            'id' => 'settings:'.$group->key,
            'title' => $group->label,
            'hint' => 'Settings',
            'href' => route('admin.settings.index', $group->key),
            'icon' => 'settings',
            'keywords' => $group->description.' '.$group->nav,
        ], SettingsRegistry::forUser($user));
    }
}
