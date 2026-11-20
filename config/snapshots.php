<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Snapshot pipeline (SEO-REN-02…10, DEP-SSR-01)
    |--------------------------------------------------------------------------
    |
    | Shared hosting has no Node, so the public pages are rendered to HTML in a GitHub Actions workflow and
    | uploaded to `POST /internal/snapshots`. Everything here stays empty until the pipeline is set up; with no
    | `hmac_secret` the site simply serves its client-rendered shell with the server-rendered head (SEO-REN-06).
    |
    */

    // Signs the upload (SEO-REN-05). The same value is the GitHub secret SNAPSHOT_HMAC_SECRET.
    'hmac_secret' => env('SNAPSHOT_HMAC_SECRET'),

    // Sent by the renderer as `X-Snapshot-Token` when it asks for a page (SEO-REN-02); GitHub secret SNAPSHOT_TOKEN.
    'token' => env('SNAPSHOT_TOKEN'),

    // "owner/repository" and a fine-grained token with `contents: write` on it (DEP-VAR-01): the publish hook
    // and "Render now" call the repository_dispatch API with them.
    'github_repository' => env('GITHUB_REPOSITORY'),
    'github_token' => env('GITHUB_DISPATCH_TOKEN'),

    // SEO-REN-05.
    'max_body_bytes' => 2 * 1024 * 1024,
    'max_request_bytes' => 6 * 1024 * 1024,
    'timestamp_tolerance_seconds' => 300,
    'uploads_per_minute' => 120,

    // SEO-REN-04 (a): a burst of publishes costs one dispatch; GitHub accepts up to 100 URLs per event.
    'debounce_minutes' => 2,
    'urls_per_dispatch' => 100,

    // SEO-REN-09.
    'coverage_threshold' => 95,

];
