<?php

namespace App\Queries\Admin;

use App\Http\Resources\Admin\ErrorRowResource;
use App\Models\ErrorEvent;
use App\Models\User;
use App\Queries\Admin\Concerns\FiltersByDate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Spatie\QueryBuilder\AllowedFilter;

/**
 * ADM-SCR-19 Errors (SEO-ANA-006): server exceptions and browser errors, grouped by message.
 *
 * @extends AdminTable<ErrorEvent>
 */
final class ErrorsTable extends AdminTable
{
    use FiltersByDate;

    public const string KEY = 'error-events';

    public function key(): string
    {
        return self::KEY;
    }

    public function permissions(): array
    {
        return ['maintenance.caches', 'maintenance.manage'];
    }

    public function url(): string
    {
        return route('admin.errors.index');
    }

    protected function baseQuery(User $actor): Builder
    {
        return ErrorEvent::query();
    }

    protected function filters(): array
    {
        return [
            AllowedFilter::callback('channel', function (Builder $query, mixed $value): void {
                $channels = array_values(array_intersect(Arr::wrap($value), [ErrorEvent::SERVER, ErrorEvent::CLIENT]));

                if (count($channels) === 1) {
                    $query->where('channel', $channels[0]);
                }
            }),
            AllowedFilter::callback('occurrences_min', fn (Builder $query, mixed $value) => is_numeric($value) ? $query->where('occurrences', '>=', (int) $value) : null),
            AllowedFilter::callback('occurrences_max', fn (Builder $query, mixed $value) => is_numeric($value) ? $query->where('occurrences', '<=', (int) $value) : null),
            ...$this->dateRange('last_seen', 'last_seen_at'),
            ...$this->dateRange('first_seen', 'first_seen_at'),
        ];
    }

    protected function sorts(): array
    {
        return ['message', 'occurrences', 'first_seen_at', 'last_seen_at'];
    }

    protected function defaultSort(): string
    {
        return '-last_seen_at';
    }

    protected function applySearch(Builder $query, string $term): void
    {
        $like = '%'.addcslashes($term, '%_\\').'%';

        $query->where(fn (Builder $query) => $query->where('message', 'like', $like)->orWhere('exception', 'like', $like)->orWhere('url', 'like', $like)->orWhere('location', 'like', $like));
    }

    protected function resource(): string
    {
        return ErrorRowResource::class;
    }

    public function exportColumns(): array
    {
        return [
            'message' => ['label' => 'Message', 'value' => fn (ErrorEvent $event): string => $event->message],
            'channel' => ['label' => 'Where', 'value' => fn (ErrorEvent $event): string => $event->channel === ErrorEvent::SERVER ? 'Server' : 'Browser'],
            'exception' => ['label' => 'Exception', 'value' => fn (ErrorEvent $event): ?string => $event->exception],
            'location' => ['label' => 'Location', 'value' => fn (ErrorEvent $event): ?string => $event->location],
            'occurrences' => ['label' => 'Times', 'value' => fn (ErrorEvent $event): int => $event->occurrences],
            'first_seen_at' => ['label' => 'First seen', 'value' => fn (ErrorEvent $event): string => $event->first_seen_at->timezone('Asia/Dhaka')->format('d M Y H:i')],
            'last_seen_at' => ['label' => 'Last seen', 'value' => fn (ErrorEvent $event): string => $event->last_seen_at->timezone('Asia/Dhaka')->format('d M Y H:i')],
        ];
    }

    public function filterOptions(User $actor): array
    {
        return [
            'channel' => [
                ['value' => ErrorEvent::SERVER, 'label' => 'Server', 'count' => ErrorEvent::query()->where('channel', ErrorEvent::SERVER)->count()],
                ['value' => ErrorEvent::CLIENT, 'label' => 'Browser', 'count' => ErrorEvent::query()->where('channel', ErrorEvent::CLIENT)->count()],
            ],
        ];
    }
}
