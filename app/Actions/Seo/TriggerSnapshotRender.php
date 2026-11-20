<?php

namespace App\Actions\Seo;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * SEO-REN-04: asks the GitHub workflow `snapshots.yml` to render pages, with the `repository_dispatch` event
 * `render-snapshots`. A list of paths renders those (at most 100 per event); no list renders every address
 * of the sitemaps. Used by the debounced publish hook, "Render now" and "Rebuild all page snapshots".
 */
final class TriggerSnapshotRender
{
    public const string EVENT = 'render-snapshots';

    /** More paths than this are not worth listing: one full render is cheaper than many events. */
    private const int FULL_RENDER_ABOVE = 500;

    /**
     * Both halves of the GitHub connection (DEP-VAR-01) are set.
     */
    public static function configured(): bool
    {
        return filled(config('snapshots.github_repository')) && filled(config('snapshots.github_token'));
    }

    /**
     * @param  list<string>|null  $paths  null = everything
     * @return array{ok: bool, message: string}
     */
    public function handle(?array $paths = null): array
    {
        if (! self::configured()) {
            return ['ok' => false, 'message' => 'The GitHub connection is not set up (GITHUB_REPOSITORY and GITHUB_DISPATCH_TOKEN in the environment).'];
        }

        $list = $paths === null ? null : array_values(array_unique($paths));
        $everything = $list === null || count($list) > self::FULL_RENDER_ABOVE;
        $batches = $list === null || $everything
            ? [[]]
            : array_chunk($list, max(1, (int) config('snapshots.urls_per_dispatch')));

        foreach ($batches as $batch) {
            $failure = $this->dispatch($batch);

            if ($failure !== null) {
                return ['ok' => false, 'message' => $failure];
            }
        }

        return [
            'ok' => true,
            'message' => match (true) {
                $list === null || $everything => 'Every page is being rendered. It takes a few minutes.',
                count($list) === 1 => 'The page is being rendered. It takes about a minute.',
                default => count($list).' pages are being rendered. It takes a few minutes.',
            },
        ];
    }

    /**
     * @param  list<string>  $paths
     */
    private function dispatch(array $paths): ?string
    {
        $repository = (string) config('snapshots.github_repository');

        try {
            $response = Http::withToken((string) config('snapshots.github_token'))
                ->acceptJson()
                ->withHeaders(['X-GitHub-Api-Version' => '2022-11-28'])
                ->timeout(10)
                ->post("https://api.github.com/repos/{$repository}/dispatches", [
                    'event_type' => self::EVENT,
                    'client_payload' => ['urls' => $paths],
                ]);
        } catch (ConnectionException) {
            return 'GitHub could not be reached. Try again in a minute.';
        }

        return match (true) {
            $response->status() === 204 => null,
            in_array($response->status(), [401, 403], true) => 'GitHub refused the token. Check GITHUB_DISPATCH_TOKEN (it needs contents: write on the repository).',
            $response->status() === 404 => 'GitHub does not know the repository, or the token cannot see it. Check GITHUB_REPOSITORY.',
            default => 'GitHub answered with status '.$response->status().'.',
        };
    }
}
