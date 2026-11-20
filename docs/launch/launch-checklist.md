# Launch checklist (DEP-LAUNCH-01, QA-OPS-01, OPEN-01…04)

Work top to bottom on **staging first**, then repeat the live items on production. Run `php artisan launch:check` on the host before and after: it ticks the items the application can see itself (marked ⚙ below). Everything else is a person's job.

## 0. Open items to close (decide before anything else)

| ID | Question | Needed for |
| --- | --- | --- |
| OPEN-01 | Production domain, and `www` or the bare domain | `APP_URL`, `SECURITY_CANONICAL_HOST`, DNS, Search Console |
| OPEN-02 | Does the hosting plan give SSH and PHP 8.4 with GD WebP (AVIF if possible)? | Deploy workflow. Without SSH: upload the `release.zip` of a deploy run by hand; a web-migration route does not exist yet (DEC-104) |
| OPEN-03 | Vector logo and official brand colours | Replace the logo files in `public/images/brand` |
| OPEN-04 | GitHub account or organisation for the repository | Deploy, snapshots, off-site backups |

## 1. Host set-up (once per environment)

- [ ] PHP 8.4 with gd (webp), intl, mbstring, pdo_mysql, fileinfo, zip, exif, bcmath; `upload_max_filesize=64M`, `post_max_size=70M`, `memory_limit=512M`, `max_execution_time=120` (DEP-PHP-01)
- [ ] `mysqldump` available (or `DB_DUMP_BINARY_PATH` set)
- [ ] Folders: `{app}/releases`, `{app}/shared/.env`, `{app}/shared/storage`; `public_html` → `{app}/current/public`
- [ ] Cron: `* * * * * cd {app}/current && php artisan schedule:run >> /dev/null 2>&1` (DEP-CRON-01)
- [ ] `shared/.env` from `.env.example` with every DEP-VAR-01 variable: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://…`, `DB_*`, `CACHE_STORE=database`, `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database`, `FILESYSTEM_DISK=public`, `MAIL_*`, `LOG_STACK=daily`, `LOG_LEVEL=warning`, `INERTIA_SSR_ENABLED=false`, `SNAPSHOT_*`, `GITHUB_*`, `TRUSTED_PROXIES`, `SECURITY_CANONICAL_HOST`, `BACKUP_NOTIFY_EMAIL`
- [ ] GitHub Environments `staging` and `production`: secrets `DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_SSH_KEY`, `DEPLOY_KNOWN_HOSTS`; variable `DEPLOY_PATH`; production also `BACKUP_GPG_PASSPHRASE`; repository secrets `SNAPSHOT_HMAC_SECRET`, `SNAPSHOT_TOKEN`, `SITE_URL`
- [ ] Staging only (DEP-ENV-02): own subdomain and database, HTTP basic auth, "Ask search engines not to index" **on**

## 2. Operations drill on staging (QA-OPS-01)

- [ ] Deploy to staging (Actions → Deploy → staging): new folder in `releases/`, `current` switched, site works ⚙ scheduler
- [ ] Roll back (Actions → Rollback → staging) and deploy again
- [ ] **Restore drill:** take the newest backup, unzip, import `db-dumps/*.sql` into an empty database, copy `storage/app` back, open the site and a project with photos
- [ ] Backup pull (Actions → Backup pull): `.zip.gpg` artifact appears; decrypt it once with the passphrase
- [ ] Snapshot pipeline end to end: publish a change, the page's snapshot refreshes (Admin → Snapshots); `curl -A "bingbot" <url>` shows the H1 and facts in the HTML
- [ ] Queue and cron: submit a test lead, the notification mail arrives within two minutes; Maintenance shows "Last run … seconds ago" ⚙
- [ ] `php artisan schedule:list` matches ARC-012 (`docs/checks/20.1-ops.php`)

## 3. Content and sign-offs

- [ ] Content audit signed (`content-audit.md`)
- [ ] UAT signed (`uat-scripts.md`), no open "Fail"
- [ ] Training sessions held (`training-notes.md`)
- [ ] Placeholder content replaced: hotline, emails, social links, HR email, offices, legal pages, About/Services text, project data ⚙ content group
- [ ] Redirects from every old-site address imported (Admin → Import → Redirects); spot-check ten
- [ ] No demo pictures on the host (`public/demo` absent) ⚙

## 4. Go-live (production)

- [ ] DNS to Cloudflare; the site proxied (orange cloud)
- [ ] SSL mode **Full (strict)**; "Always use HTTPS" on
- [ ] `TRUSTED_PROXIES` set; open the site on https: no redirect loop ⚙
- [ ] Cloudflare Cache Rule for HTML: bypass on the session cookie, the `gc_consent` cookie and the `X-Inertia` header (DEC-103); Settings → Cloudflare filled in, "Purge Cloudflare" works ⚙
- [ ] Tag `v1.0.0` on `main`: the Deploy workflow runs to production
- [ ] `php artisan migrate --force` ran; Maintenance shows migrations "Up to date"
- [ ] Mail: SPF, DKIM and DMARC records for the sending domain; send a test lead mail and check it lands in the inbox, not spam ⚙ mailer
- [ ] "Ask search engines not to index" **off**; `/robots.txt` allows crawling and names the sitemap ⚙
- [ ] `APP_DEBUG=false` ⚙; `LOG_LEVEL=warning` ⚙
- [ ] Turnstile keys in Settings → Forms; submit one form ⚙
- [ ] CSP: seven days in report-only with no unexplained reports in Admin → Errors, then `CSP_MODE=enforce` and redeploy; HSTS raised from 86400 to 31536000 after the two-week trial ⚙
- [ ] Snapshots: run "Rebuild all page snapshots"; coverage 95 % or more ⚙ (SEO-REN-09)
- [ ] Consent test (SEO-ANA-001): with a fresh browser profile no analytics request appears before "Accept"; after "Accept all" GA4/GTM load; "Reject non-essential" loads nothing ⚙ analytics id
- [ ] GA4 / GTM: a page view and a `generate_lead` event reach the property (DebugView)
- [ ] Google Search Console and Bing Webmaster verified (Settings → SEO code, or DNS) ⚙; the sitemap index `/sitemap.xml` submitted in both (SEO-ANA-005) ⚙ sitemaps
- [ ] Uptime: free UptimeRobot monitors on `/up` and `/` every 5 minutes, alerts to the client's IT address (SEO-ANA-007)
- [ ] Backups verified: the 03:00 run happened, "Last backup" on Maintenance is under a day old, the off-site artifact exists ⚙
- [ ] `php artisan launch:check` ends with **0 failing**

## 5. Lighthouse budgets (SEO-PERF-002)

Mobile, simulated Slow 4G, snapshot present, on `/` (PG-01), `/projects` (PG-02), a project page (PG-04), `/news` article (PG-14) and `/contact` (PG-17). Run in Chrome DevTools → Lighthouse, or `npx lighthouse <url> --preset=perf --form-factor=mobile`.

| Metric | Budget |
| --- | --- |
| Performance | ≥ 90 |
| Accessibility | ≥ 95 |
| Best Practices | ≥ 95 |
| SEO | 100 |
| LCP | ≤ 2.5 s |
| TBT | ≤ 200 ms |
| CLS | ≤ 0.05 |

Record the five scores here before launch: ______________________________

## 6. After launch (hypercare, two weeks)

- [ ] Day 1: read Admin → Errors, 404 monitor and Maintenance; fix or redirect
- [ ] Day 2: first Search Console coverage report; sitemap shows as read
- [ ] Day 7: switch CSP to enforce if still in report-only (see section 4)
- [ ] Day 14: raise HSTS to one year; remove the staging basic-auth bypass for the client; hand over the runbook
