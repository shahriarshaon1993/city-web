<?php

namespace App\Actions\Seo;

use App\Actions\Activity\LogActivity;
use App\Models\User;

/**
 * SEO-REN-06 "Render now" and CMS-CACHE-005 "request full snapshot rebuild": a person asks GitHub to render
 * some pages (or all of them) at once instead of waiting for the next publish hook or the nightly run. One
 * audit entry is written when the request went through.
 */
final class RenderSnapshotsNow
{
    public function __construct(private readonly TriggerSnapshotRender $trigger, private readonly LogActivity $logActivity) {}

    /**
     * @param  list<string>|null  $paths  null = every address of the sitemaps
     * @return array{ok: bool, message: string}
     */
    public function handle(User $actor, ?array $paths = null): array
    {
        $result = $this->trigger->handle($paths);

        if ($result['ok']) {
            $this->logActivity->handle(
                'seo',
                'updated',
                $paths === null ? 'Page snapshots: full render requested' : 'Page snapshots: render requested',
                $actor,
                null,
                $paths === null ? [] : ['paths' => array_slice($paths, 0, 20), 'count' => count($paths)],
            );
        }

        return $result;
    }
}
