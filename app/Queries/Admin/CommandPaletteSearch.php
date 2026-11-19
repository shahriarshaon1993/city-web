<?php

namespace App\Queries\Admin;

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\Page;
use App\Models\Post;
use App\Models\Project;
use App\Models\User;
use App\Support\Admin\CommandCatalog;
use Illuminate\Database\Eloquent\Builder;

/**
 * ADM-SCR-22 command palette: fixed entries (screens, actions, settings tabs) matched on every
 * word typed, plus projects, leads, posts and pages found in the database. Each group exists only
 * when the user may open its screen, and leads are cut down to what the user may see
 * (`Lead::visibleTo`, AC-LEAD-05), phone numbers only for those who may read contact details.
 *
 * An empty query lists the actions and the first screens, so `/` is useful before typing.
 */
final class CommandPaletteSearch
{
    /** Entity results per group. */
    private const int PER_GROUP = 5;

    /** Characters needed before the database is searched. */
    private const int MIN_ENTITY_LENGTH = 2;

    /** Screens shown before anything is typed. */
    private const int IDLE_SCREENS = 8;

    /**
     * @return list<array{key: string, label: string, items: array<int, array<string, mixed>>}>
     */
    public function handle(User $user, string $query): array
    {
        $query = trim(mb_substr($query, 0, 80));
        $words = array_values(array_filter(preg_split('/\s+/', mb_strtolower($query)) ?: []));
        $idle = $words === [];

        $groups = [
            ['key' => 'actions', 'label' => 'Actions', 'items' => $this->match(CommandCatalog::actions($user), $words, 8)],
            ['key' => 'screens', 'label' => 'Go to', 'items' => $this->match(CommandCatalog::screens($user), $words, $idle ? self::IDLE_SCREENS : 8)],
            ['key' => 'settings', 'label' => 'Settings', 'items' => $idle ? [] : $this->match(CommandCatalog::settings($user), $words, 5)],
        ];

        if (mb_strlen($query) >= self::MIN_ENTITY_LENGTH) {
            $groups[] = ['key' => 'projects', 'label' => 'Projects', 'items' => $this->projects($user, $query)];
            $groups[] = ['key' => 'leads', 'label' => 'Leads', 'items' => $this->leads($user, $query)];
            $groups[] = ['key' => 'posts', 'label' => 'News', 'items' => $this->posts($user, $query)];
            $groups[] = ['key' => 'pages', 'label' => 'Pages', 'items' => $this->pages($user, $query)];
        }

        return array_values(array_filter($groups, fn (array $group): bool => $group['items'] !== []));
    }

    /**
     * Every typed word must appear in the title, hint or keywords.
     *
     * @param  list<array{id: string, title: string, hint: string|null, href: string, icon: string, keywords: string}>  $entries
     * @param  list<string>  $words
     * @return list<array<string, mixed>>
     */
    private function match(array $entries, array $words, int $limit): array
    {
        $found = [];

        foreach ($entries as $entry) {
            $haystack = mb_strtolower($entry['title'].' '.$entry['hint'].' '.$entry['keywords']);

            foreach ($words as $word) {
                if (! str_contains($haystack, $word)) {
                    continue 2;
                }
            }

            $found[] = ['id' => $entry['id'], 'title' => $entry['title'], 'hint' => $entry['hint'], 'href' => $entry['href'], 'icon' => $entry['icon']];

            if (count($found) === $limit) {
                break;
            }
        }

        return $found;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function projects(User $user, string $query): array
    {
        if (! $user->can('viewAny', Project::class)) {
            return [];
        }

        $like = $this->like($query);

        return Project::query()
            ->where(fn (Builder $q) => $q->where('name', 'like', $like)->orWhere('slug', 'like', $like))
            ->orderBy('name')
            ->limit(self::PER_GROUP)
            ->get()
            ->map(fn (Project $project): array => [
                'id' => 'project:'.$project->id,
                'title' => $project->name,
                'hint' => $project->publish_status->label(),
                'href' => route('admin.projects.edit', $project),
                'icon' => 'building-2',
            ])->values()->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function leads(User $user, string $query): array
    {
        if (! $user->canAny(['leads.view-all', 'leads.view-assigned'])) {
            return [];
        }

        $like = $this->like($query);
        $contact = $user->can('viewContact', Lead::class);
        $digits = preg_replace('/\D/', '', $query) ?? '';
        $phoneLike = strlen($digits) >= 4 && preg_match('/^[\d\s+\-()]+$/', $query) === 1
            // 01712… is how people type the number the table stores as +8801712….
            ? '%'.(str_starts_with($digits, '0') ? '88'.$digits : $digits).'%'
            : null;

        return Lead::query()
            ->visibleTo($user)
            ->where('status', '!=', LeadStatus::Spam->value)
            ->where(function (Builder $q) use ($like, $contact, $phoneLike): void {
                $q->where('name', 'like', $like)->orWhere('reference', 'like', $like);

                if ($contact) {
                    $q->orWhere('email', 'like', $like);

                    if ($phoneLike !== null) {
                        $q->orWhere('phone', 'like', $phoneLike);
                    }
                }
            })
            ->latest()
            ->limit(self::PER_GROUP)
            ->get()
            ->map(fn (Lead $lead): array => [
                'id' => 'lead:'.$lead->id,
                'title' => $lead->name,
                'hint' => ($contact && $lead->phone !== '' ? $lead->phone.' · ' : '').$lead->reference.' · '.$lead->status->label(),
                'href' => route('admin.leads.show', $lead),
                'icon' => 'phone-call',
            ])->values()->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function posts(User $user, string $query): array
    {
        if (! $user->can('viewAny', Post::class)) {
            return [];
        }

        $like = $this->like($query);

        return Post::query()
            ->where(fn (Builder $q) => $q->where('title', 'like', $like)->orWhere('slug', 'like', $like))
            ->latest('id')
            ->limit(self::PER_GROUP)
            ->get()
            ->map(fn (Post $post): array => [
                'id' => 'post:'.$post->id,
                'title' => $post->title,
                'hint' => $post->publish_status->label(),
                'href' => route('admin.news.edit', $post),
                'icon' => 'newspaper',
            ])->values()->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function pages(User $user, string $query): array
    {
        if (! $user->can('viewAny', Page::class)) {
            return [];
        }

        $like = $this->like($query);

        return Page::query()
            ->where(fn (Builder $q) => $q->where('title', 'like', $like)->orWhere('slug', 'like', $like))
            ->orderBy('title')
            ->limit(self::PER_GROUP * 2)
            ->get()
            ->filter(fn (Page $page): bool => $user->can('view', $page))
            ->take(self::PER_GROUP)
            ->map(fn (Page $page): array => [
                'id' => 'page:'.$page->id,
                'title' => $page->title,
                'hint' => $page->publish_status->label(),
                'href' => route('admin.pages.edit', $page),
                'icon' => 'layout-template',
            ])->values()->all();
    }

    private function like(string $query): string
    {
        return '%'.addcslashes($query, '%_\\').'%';
    }
}
