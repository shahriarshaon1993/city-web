<?php

namespace App\Http\Controllers\Internal;

use App\Actions\Seo\StoreSnapshot;
use App\Http\Controllers\Controller;
use App\Http\Requests\Internal\StoreSnapshotRequest;
use Illuminate\Http\Response;

/**
 * `POST /internal/snapshots` (SEO-REN-02/05): the GitHub renderer uploads one rendered page. The
 * signature is checked by `VerifySnapshotSignature` before anything here runs; no CSRF (the caller is a
 * workflow, not a browser) and no session.
 */
class SnapshotController extends Controller
{
    public function store(StoreSnapshotRequest $request, StoreSnapshot $storeSnapshot): Response
    {
        $storeSnapshot->handle(
            $request->string('url')->toString(),
            $request->string('page')->toString(),
            $request->string('body')->toString(),
        );

        return response()->noContent();
    }
}
