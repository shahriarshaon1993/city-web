<?php

namespace App\Support\Seo\JsonLd;

use App\Enums\EmploymentType;
use App\Models\JobPost;
use Spatie\SchemaOrg\JobPosting;
use Spatie\SchemaOrg\Schema;

/**
 * SEO-SD-014: `JobPosting`. The deadline is 23:59 Asia/Dhaka; `baseSalary` only when both ends of a
 * monthly range were entered (never the free-text salary line).
 */
final class JobNode
{
    /**
     * @param  array<string, mixed>  $detail  `JobPost` prop (its `sections` hold the description HTML)
     */
    public static function make(JobPost $job, array $detail): JobPosting
    {
        $description = '';

        foreach ($detail['sections'] as $section) {
            $description .= '<h2>'.e($section['heading']).'</h2>'.$section['body'];
        }

        $hasSalary = $job->salary_min_bdt !== null && $job->salary_max_bdt !== null;

        return Schema::jobPosting()
            ->title($job->title)
            ->description($description === '' ? e($job->summary) : $description)
            ->datePosted(Nodes::moment($job->published_at))
            ->validThrough($job->deadline->setTimezone('Asia/Dhaka')->setTime(23, 59))
            ->employmentType(self::employmentType($job->employment_type))
            ->setProperty('hiringOrganization', Nodes::organization())
            ->jobLocation(Schema::place()->address(Nodes::address(null, $job->office->city ?? 'Dhaka', $job->office->postal_code ?? null)))
            ->baseSalary($hasSalary ? Schema::monetaryAmount()
                ->currency('BDT')
                ->value(Schema::quantitativeValue()->minValue($job->salary_min_bdt)->maxValue($job->salary_max_bdt)->unitText('MONTH')) : null)
            ->directApply(true);
    }

    private static function employmentType(EmploymentType $type): string
    {
        return match ($type) {
            EmploymentType::FullTime => 'FULL_TIME',
            EmploymentType::PartTime => 'PART_TIME',
            EmploymentType::Contract => 'CONTRACTOR',
            EmploymentType::Internship => 'INTERN',
        };
    }
}
