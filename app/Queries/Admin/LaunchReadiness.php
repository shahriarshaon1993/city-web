<?php

namespace App\Queries\Admin;

use App\Support\Settings\Settings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * DEP-LAUNCH-01: the launch checklist items the application can see for itself (`php artisan launch:check`).
 * Read-only. `fail` blocks the launch, `warn` needs a person's decision, `ok` is done. Items it cannot see
 * (DNS, SPF/DKIM/DMARC, Search Console submission, uptime monitor, Lighthouse) are in docs/launch/launch-checklist.md.
 */
final class LaunchReadiness
{
    public const string OK = 'ok';

    public const string WARN = 'warn';

    public const string FAIL = 'fail';

    /**
     * @return list<array{group: string, label: string, status: string, detail: string}>
     */
    public function handle(): array
    {
        $rows = [];
        $add = function (string $group, string $label, string $status, string $detail = '') use (&$rows): void {
            $rows[] = ['group' => $group, 'label' => $label, 'status' => $status, 'detail' => $detail];
        };

        $this->environment($add);
        $this->security($add);
        $this->runtime($add);
        $this->search($add);
        $this->content($add);

        return $rows;
    }

    /**
     * @param  callable(string, string, string, string=): void  $add
     */
    private function environment(callable $add): void
    {
        $url = (string) config('app.url');
        $level = (string) config('logging.channels.daily.level');

        $add('Environment', 'APP_ENV is production', app()->isProduction() ? self::OK : self::FAIL, 'Now: '.app()->environment());
        $add('Environment', 'APP_DEBUG is off', config('app.debug') ? self::FAIL : self::OK, config('app.debug') ? 'Debug mode shows internals to visitors.' : '');
        $add('Environment', 'APP_URL is the live https address', str_starts_with($url, 'https://') && ! str_contains($url, 'localhost') && ! str_contains($url, '.test') ? self::OK : self::FAIL, 'Now: '.$url);
        $add('Environment', 'Log level is warning or higher', in_array($level, ['warning', 'error', 'critical'], true) ? self::OK : self::WARN, 'LOG_LEVEL=warning in production (NFR-LOG-01); now: '.$level);
        $add('Environment', 'Mail is delivered', in_array(config('mail.default'), ['log', 'array'], true) ? self::FAIL : self::OK, 'MAIL_MAILER is '.config('mail.default').'; lead notifications and the newsletter need a real mailer.');
        $add('Environment', 'Mail sender is the company address', str_ends_with((string) config('mail.from.address'), '@example.com') ? self::FAIL : self::OK, 'MAIL_FROM_ADDRESS is '.config('mail.from.address'));
    }

    /**
     * @param  callable(string, string, string, string=): void  $add
     */
    private function security(callable $add): void
    {
        $csp = (string) config('security.csp_mode');

        $add('Security', 'CSP is enforced', match ($csp) {
            'enforce' => self::OK,
            'report-only' => self::WARN,
            default => self::FAIL,
        }, $csp === 'report-only' ? 'Still in the 7-day report-only trial: check Admin > Errors for CSP reports, then set CSP_MODE=enforce.' : 'CSP_MODE is '.$csp);
        $add('Security', 'HSTS max-age is one year', (int) config('security.hsts_max_age') >= 31_536_000 ? self::OK : self::WARN, 'Now: '.config('security.hsts_max_age').' s. Raise it after the 2-week trial (SEO-TEC-006).');
        $add('Security', 'Trusted proxies are set (Cloudflare)', filled(config('security.trusted_proxies')) ? self::OK : self::WARN, 'Without TRUSTED_PROXIES an https visitor behind Cloudflare may look like http.');
        $add('Security', 'Canonical host is set', filled(config('security.canonical_host')) ? self::OK : self::WARN, 'OPEN-01: www or apex. Leave empty only if the host redirects elsewhere.');
        $add('Security', 'Turnstile keys are set', filled(Settings::get('forms', 'turnstile_site_key')) && Settings::hasSecret('forms', 'turnstile_secret') ? self::OK : self::WARN, 'Settings > Forms. Without them forms rely on the honeypot and rate limits alone.');
    }

    /**
     * @param  callable(string, string, string, string=): void  $add
     */
    private function runtime(callable $add): void
    {
        $add('Runtime', 'Queue, cache and sessions use the database', config('queue.default') === 'database' && config('cache.default') === 'database' && config('session.driver') === 'database' ? self::OK : self::WARN, 'DEP-VAR-01. Now: queue '.config('queue.default').', cache '.config('cache.default').', session '.config('session.driver'));

        $beat = Cache::get(SystemStatus::SCHEDULER_KEY);
        $add('Runtime', 'Scheduler ran in the last 5 minutes', is_int($beat) && $beat >= now()->subMinutes(5)->getTimestamp() ? self::OK : self::FAIL, is_int($beat) ? 'Last run '.now()->setTimestamp($beat)->diffForHumans() : 'No run recorded: add the host cron (DEP-CRON-01).');

        try {
            $failed = DB::table((string) config('queue.failed.table', 'failed_jobs'))->count();
            $add('Runtime', 'No failed jobs', $failed === 0 ? self::OK : self::WARN, $failed === 0 ? '' : "{$failed} failed: php artisan queue:failed");
        } catch (Throwable) {
            $add('Runtime', 'No failed jobs', self::WARN, 'The failed-jobs table could not be read.');
        }

        $backup = collect((new SystemStatus)->data())->firstWhere('label', 'Last backup');
        $add('Runtime', 'A backup ran in the last 26 hours', ($backup['status'] ?? '') === 'ok' ? self::OK : self::FAIL, (string) ($backup['value'] ?? 'Unavailable'));
    }

    /**
     * @param  callable(string, string, string, string=): void  $add
     */
    private function search(callable $add): void
    {
        $noindex = (bool) Settings::get('seo', 'noindex');

        $add('Search and analytics', 'Search engines may index the site', $noindex ? self::FAIL : self::OK, $noindex ? 'Settings > SEO > "Ask search engines not to index the site" is on.' : '');
        $add('Search and analytics', 'Google Search Console code is set', filled(Settings::get('seo', 'gsc_verification')) ? self::OK : self::WARN, 'Or verify by DNS TXT (SEO-ANA-005).');
        $add('Search and analytics', 'Bing Webmaster code is set', filled(Settings::get('seo', 'bing_verification')) ? self::OK : self::WARN);
        $add('Search and analytics', 'Analytics ID is set', filled(Settings::get('analytics', 'gtm_id')) || filled(Settings::get('analytics', 'ga4_id')) ? self::OK : self::WARN, 'Settings > Analytics. Nothing loads before consent.');

        $sitemap = (new SitemapStatus)->handle();
        $urls = array_sum(array_map(fn (array $section): int => (int) $section['urls'], $sitemap['sections']));
        $add('Search and analytics', 'Sitemaps are generated', $sitemap['generated_at'] !== null && $urls > 0 ? self::OK : self::FAIL, $urls.' addresses. Index: '.$sitemap['index_url']);

        $threshold = (int) config('snapshots.coverage_threshold');
        $health = SnapshotStatus::health();

        if (SnapshotStatus::mode() === 'off') {
            $add('Search and analytics', 'Page snapshots serve crawlers', self::FAIL, 'The snapshot pipeline is not configured (SNAPSHOT_HMAC_SECRET empty): crawlers get client-rendered pages.');
        } elseif ($health === null) {
            $add('Search and analytics', "Snapshot coverage is {$threshold}% or more", self::WARN, 'No coverage check yet: php artisan snapshots:check');
        } else {
            $add('Search and analytics', "Snapshot coverage is {$threshold}% or more", $health['coverage'] >= $threshold ? self::OK : self::FAIL, number_format($health['coverage'], 1).'% ('.$health['current'].' of '.$health['total'].' pages)');
        }

        $add('Search and analytics', 'Cloudflare cache purge is connected', Settings::hasSecret('cloudflare', 'api_token') && filled(Settings::get('cloudflare', 'zone_id')) ? self::OK : self::WARN, 'Settings > Cloudflare. Without it, edited pages can take up to 5 minutes to show.');
    }

    /**
     * @param  callable(string, string, string, string=): void  $add
     */
    private function content(callable $add): void
    {
        $add('Content', 'Hotline was entered', Settings::stored('contact', 'hotline') === null ? self::FAIL : self::OK, Settings::stored('contact', 'hotline') === null ? 'Settings > Contact still shows the placeholder number.' : '');
        $add('Content', 'Contact emails were entered', Settings::stored('contact', 'emails') === null ? self::FAIL : self::OK, Settings::stored('contact', 'emails') === null ? 'Settings > Contact still shows placeholder addresses.' : '');
        $add('Content', 'Social profile links were entered', Settings::stored('social', 'facebook') === null && Settings::stored('social', 'instagram') === null ? self::WARN : self::OK, 'Settings > Social shows placeholder profile links until something is saved.');
        $add('Content', 'No demo photos are deployed', is_dir(public_path('demo')) ? self::WARN : self::OK, 'public/demo holds placeholder pictures (DEC-31); real content uses the media library.');
        $add('Content', 'HR email address was entered', Settings::stored('page_copy', 'careers_email') === null ? self::WARN : self::OK, 'Settings > Page copy > Careers shows careers@gemconcity.com until it is saved.');
    }
}
