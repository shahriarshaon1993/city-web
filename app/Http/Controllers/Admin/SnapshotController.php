<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Seo\RenderSnapshotsNow;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RenderSnapshotsRequest;
use App\Http\Requests\Admin\SnapshotActionRequest;
use App\Jobs\CheckSnapshotCoverageJob;
use App\Queries\Admin\SnapshotStatus;
use App\Support\Toasts\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * ADM-SCR-14 Snapshots tab (SEO-REN-06/09): whether the pipeline is set up, coverage, the addresses that
 * missed in the last 24 hours, "Render now", "Rebuild all" and "Check now". `seo.view` reads, `seo.manage`
 * writes.
 */
class SnapshotController extends Controller
{
    public function index(Request $request, SnapshotStatus $status): Response
    {
        return Inertia::render('admin/Snapshots', [
            ...$status->handle(),
            'canManage' => $request->user()->can('seo.manage'),
            'environment' => app()->environment(),
            'breadcrumbs' => [
                ['title' => 'SEO', 'href' => null],
                ['title' => 'Snapshots', 'href' => null],
            ],
        ]);
    }

    public function render(RenderSnapshotsRequest $request, RenderSnapshotsNow $render): RedirectResponse
    {
        /** @var list<string> $paths */
        $paths = array_values($request->validated('paths'));

        return $this->respond($render->handle($request->user(), $paths));
    }

    public function rebuild(SnapshotActionRequest $request, RenderSnapshotsNow $render): RedirectResponse
    {
        return $this->respond($render->handle($request->user()));
    }

    public function check(SnapshotActionRequest $request): RedirectResponse
    {
        CheckSnapshotCoverageJob::dispatch();

        Toast::success('Coverage check started')
            ->description('It takes a minute or two. Reload this page to see the result.')
            ->flash();

        return back();
    }

    /**
     * @param  array{ok: bool, message: string}  $result
     */
    private function respond(array $result): RedirectResponse
    {
        ($result['ok'] ? Toast::success('Render requested') : Toast::error('Could not request the render'))
            ->description($result['message'])
            ->flash();

        return back();
    }
}
