<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Monitoring\DeleteErrorEvents;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BulkErrorEventsRequest;
use App\Models\ErrorEvent;
use App\Queries\Admin\ErrorsTable;
use App\Support\Toasts\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * ADM-SCR-19 Errors (SEO-ANA-006): the last 200 server and browser errors grouped by message.
 * Clearing is for good (monitoring data, no Recycle bin).
 */
class ErrorController extends Controller
{
    public function index(Request $request, ErrorsTable $table): Response|RedirectResponse
    {
        Gate::authorize('viewAny', ErrorEvent::class);

        $actor = $request->user();

        if (($url = $table->viewRedirect($request, $actor)) !== null) {
            return redirect($url);
        }

        return Inertia::render('admin/Errors', [
            ...$table->props($request, $actor),
            'canShareViews' => $actor->can('views.share'),
            'keep' => ErrorEvent::KEEP,
            'retentionDays' => ErrorEvent::RETENTION_DAYS,
            'breadcrumbs' => [
                ['title' => 'System', 'href' => null],
                ['title' => 'Errors', 'href' => null],
            ],
        ]);
    }

    public function destroy(Request $request, ErrorEvent $error, DeleteErrorEvents $deleteErrorEvents): RedirectResponse
    {
        Gate::authorize('delete', $error);

        $deleteErrorEvents->handle($request->user(), collect([$error]));

        Toast::success('Error cleared')->description(mb_substr($error->message, 0, 120))->flash();

        return back();
    }

    public function bulk(BulkErrorEventsRequest $request, ErrorsTable $table, DeleteErrorEvents $deleteErrorEvents): RedirectResponse
    {
        $events = $table->selection($request, $request->user())->limit(BulkErrorEventsRequest::MAX_IDS * 20)->get();
        $count = $deleteErrorEvents->handle($request->user(), $events);

        Toast::success($count.' '.($count === 1 ? 'error' : 'errors').' cleared')->flash();

        return back();
    }
}
