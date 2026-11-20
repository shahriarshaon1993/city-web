<?php

namespace App\Actions\Cdn;

use App\Support\Settings\Settings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * CMS-CACHE-004 / CMS-CACHE-005: removes pages from Cloudflare's cache through the free API. A list of
 * paths purges those addresses (30 per call); no list, or more than `max_files`, purges everything.
 * The zone ID and API token come from Settings → Cloudflare; without them nothing happens.
 */
final class PurgeCloudflare
{
    private const string ENDPOINT = 'https://api.cloudflare.com/client/v4/zones/%s/purge_cache';

    public static function configured(): bool
    {
        return filled(Settings::get('cloudflare', 'zone_id')) && Settings::hasSecret('cloudflare', 'api_token');
    }

    /**
     * @param  list<string>|null  $paths  null = everything
     * @return array{ok: bool, message: string}
     */
    public function handle(?array $paths = null): array
    {
        $zone = (string) Settings::get('cloudflare', 'zone_id');
        $token = Settings::secret('cloudflare', 'api_token');

        if ($zone === '' || $token === null || $token === '') {
            return ['ok' => false, 'message' => 'Cloudflare is not connected. Add the zone ID and API token under Settings → Cloudflare.'];
        }

        $files = $paths === null ? null : array_values(array_unique(array_map($this->absolute(...), $paths)));
        $everything = $files === null || count($files) > (int) config('security.cloudflare.max_files');
        $bodies = $everything
            ? [['purge_everything' => true]]
            : array_map(fn (array $chunk): array => ['files' => $chunk], array_chunk($files, max(1, (int) config('security.cloudflare.files_per_call'))));

        foreach ($bodies as $body) {
            $failure = $this->send($zone, $token, $body);

            if ($failure !== null) {
                return ['ok' => false, 'message' => $failure];
            }
        }

        return [
            'ok' => true,
            'message' => $everything ? 'Every cached page was purged from Cloudflare.' : count($files).' '.(count($files) === 1 ? 'page was' : 'pages were').' purged from Cloudflare.',
        ];
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function send(string $zone, string $token, array $body): ?string
    {
        try {
            $response = Http::withToken($token)->acceptJson()->timeout(10)->post(sprintf(self::ENDPOINT, $zone), $body);
        } catch (ConnectionException) {
            return 'Cloudflare could not be reached. Try again in a minute.';
        }

        if ($response->successful() && $response->json('success') === true) {
            return null;
        }

        $reason = $response->json('errors.0.message');

        return 'Cloudflare refused the purge'.(is_string($reason) && $reason !== '' ? ': '.mb_substr($reason, 0, 160) : ' (HTTP '.$response->status().').');
    }

    private function absolute(string $path): string
    {
        return rtrim((string) config('app.url'), '/').'/'.ltrim($path, '/');
    }
}
