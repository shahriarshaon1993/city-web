<?php

namespace App\Support\Seo\JsonLd;

use Spatie\SchemaOrg\Accommodation;
use Spatie\SchemaOrg\Apartment;
use Spatie\SchemaOrg\ApartmentComplex;
use Spatie\SchemaOrg\BaseType;
use Spatie\SchemaOrg\Offer;
use Spatie\SchemaOrg\Place;
use Spatie\SchemaOrg\PropertyValue;
use Spatie\SchemaOrg\QuantitativeValue;
use Spatie\SchemaOrg\Schema;

/**
 * PG-04 JSON-LD (SEO-SD-005, SEO-SD-006, SEO-SD-015): the listing, the property, one node per unit type
 * and an `Offer` per priced unit. It reads the `ProjectDetail` prop, so it can only say what the page
 * shows: a hidden price is `null` there and therefore never becomes an `Offer` (AC-PROJ-01).
 */
final class ProjectNodes
{
    /**
     * @param  array<string, mixed>  $project  ProjectDetail prop
     * @param  array{published: string|null, modified: string|null}  $dates
     * @return list<BaseType>
     */
    public static function make(array $project, array $dates): array
    {
        $url = (string) Nodes::absolute($project['url']);
        $segment = (string) $project['segment'];
        $units = self::units($project, $url, $segment);
        $photos = array_map(fn (array $item): mixed => $item['image'], $project['gallery']);

        $nodes = [
            Schema::realEstateListing()
                ->identifier("{$url}#listing")
                ->url($url)
                ->name((string) $project['name'])
                ->datePosted(Nodes::moment($dates['published']))
                ->dateModified(Nodes::moment($dates['modified']))
                ->image(Nodes::imageUrls([$project['cover'], ...$photos]) ?: null)
                ->setProperty('mainEntity', ['@id' => "{$url}#property"])
                ->setProperty('breadcrumb', ['@id' => "{$url}#breadcrumb"]),
            self::property($project, $url, $segment, array_column($units, 'node')),
        ];

        foreach ($units as $unit) {
            if ($unit['offer'] !== null) {
                $nodes[] = $unit['offer'];
            }
        }

        $video = ProjectVideoNode::make($project['video'] ?? null, $dates['published'], Nodes::text($project['tagline'] ?? null));

        return $video === null ? $nodes : [...$nodes, $video];
    }

    /**
     * @param  array<string, mixed>  $project
     * @param  list<Accommodation|Apartment>  $units
     */
    private static function property(array $project, string $url, string $segment, array $units): ApartmentComplex|Place
    {
        $facts = $project['facts'];
        $residential = in_array($segment, ['residential', 'mixed_use'], true);
        $node = $residential ? Schema::apartmentComplex() : Schema::place();
        $area = $project['location'];

        $amenities = array_map(
            fn (array $amenity) => Schema::locationFeatureSpecification()->name($amenity['name'])->value(true),
            $project['amenities'],
        );

        $node->identifier("{$url}#property")
            ->name((string) $project['name'])
            ->description(Nodes::text($project['overview'] ?? null) ?? Nodes::text($project['tagline'] ?? null))
            ->address(Nodes::address($project['address'] ?? $facts['address'], trim("{$area['area']}, {$area['city']}", ', ')))
            ->geo(Nodes::geo($project['coordinates']['lat'] ?? null, $project['coordinates']['lng'] ?? null))
            ->amenityFeature($amenities ?: null)
            ->photo(Nodes::imageObject($project['cover']))
            ->additionalProperty(self::facts($facts) ?: null)
            ->containsPlace($units ?: null);

        if ($residential && $facts['total_units'] !== null) {
            $node->setProperty('numberOfAccommodationUnits', (int) $facts['total_units']);
        }

        return $node;
    }

    /**
     * @param  array<string, mixed>  $facts
     * @return list<PropertyValue>
     */
    private static function facts(array $facts): array
    {
        $rows = [];

        if ($facts['land_area_katha'] !== null) {
            $rows[] = Schema::propertyValue()->name('Land area')->value($facts['land_area_katha'])->unitText('katha');
        }

        $handover = Nodes::moment($facts['handover_date'])?->toDateString();

        foreach ([['Storeys', $facts['storeys']], ['RAJUK approval no.', $facts['rajuk_approval_no']], ['Handover date', $handover]] as [$name, $value]) {
            if ($value !== null && $value !== '') {
                $rows[] = Schema::propertyValue()->name($name)->value($value);
            }
        }

        return $rows;
    }

    /**
     * One place node per unit type (land has none) and the offer of the priced ones.
     *
     * @param  array<string, mixed>  $project
     * @return list<array{node: Accommodation|Apartment, offer: Offer|null}>
     */
    private static function units(array $project, string $url, string $segment): array
    {
        if ($segment === 'land') {
            return [];
        }

        $units = [];

        foreach ($project['unit_types'] as $unit) {
            $id = "{$url}#unit-{$unit['id']}";
            $apartment = $segment === 'residential' || ($segment === 'mixed_use' && $unit['bedrooms'] !== null);
            $node = $apartment ? Schema::apartment() : Schema::accommodation();

            $node->identifier($id)->name($unit['name'])->floorSize(self::floorSize($unit['size_sft'], $unit['size_sft_max']));

            if ($apartment) {
                $node->setProperty('numberOfBedrooms', $unit['bedrooms'] === null ? null : (int) $unit['bedrooms']);
                $node->setProperty('numberOfBathroomsTotal', $unit['bathrooms'] === null ? null : (int) $unit['bathrooms']);
            } else {
                $node->setProperty('accommodationCategory', self::category($unit['name']));
            }

            $units[] = ['node' => $node, 'offer' => self::offer($unit, $id)];
        }

        return $units;
    }

    /**
     * SEO-SD-006: only for a unit whose price the page shows.
     *
     * @param  array<string, mixed>  $unit
     */
    private static function offer(array $unit, string $unitId): ?Offer
    {
        if ($unit['price_bdt'] === null) {
            return null;
        }

        return Schema::offer()
            ->price((int) $unit['price_bdt'])
            ->priceCurrency('BDT')
            ->setProperty('itemOffered', ['@id' => $unitId])
            ->setProperty('availability', $unit['availability'] === 'sold_out' ? 'https://schema.org/SoldOut' : 'https://schema.org/InStock')
            ->setProperty('seller', Nodes::organization());
    }

    private static function floorSize(int|float $min, int|float|null $max): QuantitativeValue
    {
        $value = Schema::quantitativeValue()->unitCode('FTK');

        return $max === null || $max == $min
            ? $value->value($min)
            : $value->minValue($min)->maxValue($max);
    }

    /** Commercial units are offices unless the name says shop, retail or showroom. */
    private static function category(string $name): string
    {
        return preg_match('/\b(shop|retail|showroom|store|market)\b/i', $name) === 1 ? 'Retail' : 'Office';
    }
}
