<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Queries\Admin\CommandPaletteSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * ADM-SCR-22 command palette: JSON groups for `/` and Ctrl/⌘+K. Read-only; every group is cut
 * down to the signed-in user's permissions inside the Query.
 */
class SearchController extends Controller
{
    public function __invoke(Request $request, CommandPaletteSearch $search): JsonResponse
    {
        $validated = $request->validate(['q' => ['nullable', 'string', 'max:80']]);

        return response()->json([
            'groups' => $search->handle($request->user(), (string) ($validated['q'] ?? '')),
        ])->header('Cache-Control', 'private, no-store');
    }
}
