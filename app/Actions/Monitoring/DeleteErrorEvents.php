<?php

namespace App\Actions\Monitoring;

use App\Actions\Activity\LogActivity;
use App\Models\ErrorEvent;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * ADM-SCR-19: error rows are monitoring data, removed for good (no Recycle bin). An error that
 * happens again is simply listed again as a new group.
 */
final class DeleteErrorEvents
{
    public function __construct(private readonly LogActivity $logActivity) {}

    /**
     * @param  Collection<int, ErrorEvent>  $events
     */
    public function handle(User $actor, Collection $events): int
    {
        if ($events->isEmpty()) {
            return 0;
        }

        ErrorEvent::query()->whereKey($events->pluck('id')->all())->delete();

        $this->logActivity->handle('system', 'deleted', $events->count().' error group(s) cleared', $actor, null, [
            'messages' => $events->pluck('message')->map(fn (string $message): string => mb_substr($message, 0, 120))->take(10)->values()->all(),
        ]);

        return $events->count();
    }
}
