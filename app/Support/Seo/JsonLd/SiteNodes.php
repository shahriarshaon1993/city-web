<?php

namespace App\Support\Seo\JsonLd;

use App\Queries\Site\SocialContent;
use App\Support\Seo\SeoData;
use App\Support\Settings\Settings;
use App\Support\Settings\SharedSettings;
use Spatie\SchemaOrg\OpeningHoursSpecification;
use Spatie\SchemaOrg\Organization;
use Spatie\SchemaOrg\RealEstateAgent;
use Spatie\SchemaOrg\Schema;
use Spatie\SchemaOrg\WebSite;

/**
 * The nodes every indexable page carries and the office nodes of Home and Contact
 * (SEO-SD-001, SEO-SD-002, SEO-SD-003). Company data comes from Settings (12.1) and the offices table.
 */
final class SiteNodes
{
    private const array DAYS = ['Sat' => 'Saturday', 'Sun' => 'Sunday', 'Mon' => 'Monday', 'Tue' => 'Tuesday', 'Wed' => 'Wednesday', 'Thu' => 'Thursday', 'Fri' => 'Friday'];

    /**
     * SEO-SD-001: the company, `{site}/#organization`.
     */
    public static function organization(): Organization
    {
        $general = Settings::group('general');
        $contact = Settings::group('contact');
        $site = SharedSettings::site();
        $name = (string) $general['site_name'];
        $legalName = trim((string) ($general['legal_name'] ?? ''));
        $parent = trim((string) ($general['parent_company_name'] ?? ''));
        $hotline = trim((string) ($contact['hotline'] ?? ''));

        return Schema::organization()
            ->identifier(Nodes::organizationId())
            ->name($name)
            ->legalName($legalName === '' ? $name : $legalName)
            ->url(SeoData::absoluteUrl('/'))
            ->logo(Nodes::imageObject(['fallback' => $site['logos']['dark']]))
            ->sameAs(array_values(array_filter((array) Settings::group('social'), fn (mixed $url): bool => is_string($url) && $url !== '')) ?: null)
            ->parentOrganization($parent === '' ? null : Schema::organization()->name($parent)->url($general['parent_company_url'] ?: null))
            ->contactPoint($hotline === '' ? null : Schema::contactPoint()
                ->telephone($hotline)
                ->contactType('sales')
                ->areaServed('BD')
                ->availableLanguage(['en', 'bn']));
    }

    /**
     * SEO-SD-002: the site and its search, `{site}/#website`.
     */
    public static function website(): WebSite
    {
        return Schema::webSite()
            ->identifier(SeoData::absoluteUrl('/').'#website')
            ->url(SeoData::absoluteUrl('/'))
            ->name((string) Settings::group('general')['site_name'])
            ->setProperty('publisher', Nodes::organization())
            ->potentialAction(Schema::searchAction()
                ->target(Schema::entryPoint()->urlTemplate(SeoData::absoluteUrl('/search').'?q={search_term_string}'))
                ->setProperty('query-input', 'required name=search_term_string'));
    }

    /**
     * SEO-SD-003: one `RealEstateAgent` per office (a developer's sales office).
     *
     * @return list<RealEstateAgent>
     */
    public static function offices(): array
    {
        $nodes = [];

        foreach (SocialContent::offices() as $office) {
            $phones = is_array($office['phones']) ? array_values($office['phones']) : [];

            $nodes[] = Schema::realEstateAgent()
                ->identifier(SeoData::absoluteUrl('/')."#office-{$office['id']}")
                ->name($office['name'])
                ->url(SeoData::absoluteUrl('/contact'))
                ->telephone($phones[0] ?? null)
                ->email($office['email'])
                ->priceRange('৳৳৳')
                ->address(Nodes::address($office['address'], $office['city'], $office['postal_code']))
                ->geo(Nodes::geo($office['latitude'], $office['longitude']))
                ->openingHoursSpecification(self::hours($office['hours']) ?: null)
                ->setProperty('parentOrganization', Nodes::organization());
        }

        return $nodes;
    }

    /**
     * @param  mixed  $hours  `list<array{days: list<string>, opens: string, closes: string}>`
     * @return list<OpeningHoursSpecification>
     */
    private static function hours(mixed $hours): array
    {
        $specs = [];

        foreach (is_array($hours) ? $hours : [] as $row) {
            $days = array_values(array_filter(array_map(fn (string $day): ?string => self::DAYS[$day] ?? null, (array) ($row['days'] ?? []))));

            if ($days !== [] && isset($row['opens'], $row['closes'])) {
                $specs[] = Schema::openingHoursSpecification()->setProperty('dayOfWeek', $days)->opens($row['opens'])->closes($row['closes']);
            }
        }

        return $specs;
    }
}
