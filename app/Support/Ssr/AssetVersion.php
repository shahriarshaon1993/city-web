<?php

namespace App\Support\Ssr;

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Http\Request;

/**
 * The Inertia asset version of the public site (the hash of the Vite manifest plus the root view). It is
 * part of every props hash, so a deploy invalidates every snapshot (SEO-REN-04 (c)).
 */
final class AssetVersion
{
    public static function current(): string
    {
        return (string) app(HandleInertiaRequests::class)->version(Request::create('/'));
    }
}
