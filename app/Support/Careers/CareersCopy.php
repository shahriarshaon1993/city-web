<?php

namespace App\Support\Careers;

use App\Support\Settings\PageCopy;

/**
 * Labels and copy of PG-15/16 (CMS-000a: copy comes from props, not from Vue). The prose is read from
 * Settings → Page copy (CMS-000); the job posts themselves are edited under Careers in the admin.
 */
final class CareersCopy
{
    /** The side note of the application form: the editor's sentence with {email} turned into a mailto link. */
    private static function applySide(): string
    {
        $email = PageCopy::get('careers_email');
        $link = '<a href="mailto:'.e($email).'">'.e($email).'</a>';

        return '<p>'.str_replace(e('{email}'), $link, e(PageCopy::get('careers_apply_side'))).'</p>';
    }

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            'title' => PageCopy::get('careers_title'),
            'description' => PageCopy::get('careers_description'),
            'roles_heading' => 'Open roles',
            'roles_count' => '{n} open roles',
            'roles_count_one' => '1 open role',
            'all_label' => 'All',
            'department_label' => 'Department',
            'location_label' => 'Location',
            'type_label' => 'Type',
            'apply_by_label' => 'Apply by',
            'no_match_title' => 'No roles match these filters',
            'no_match_body' => PageCopy::get('careers_no_match_body'),
            'no_match_action' => 'Show all roles',
            'no_openings_title' => PageCopy::get('careers_no_openings_title'),
            'no_openings_body' => PageCopy::get('careers_no_openings_body'),
            'cv_heading' => 'Send us your CV',
            'cv_intro' => PageCopy::get('careers_cv_intro'),
            'about_heading' => 'About the role',
            'responsibilities_heading' => 'What you will do',
            'requirements_heading' => 'What you bring',
            'benefits_heading' => 'What we offer',
            'summary_heading' => 'Role at a glance',
            'department_term' => 'Department',
            'location_term' => 'Location',
            'type_term' => 'Employment type',
            'experience_term' => 'Experience',
            'salary_term' => 'Salary',
            'deadline_term' => 'Deadline',
            'apply_now' => 'Apply now',
            'apply_heading' => 'Apply for this role',
            'apply_intro' => PageCopy::get('careers_apply_intro'),
            'apply_side' => self::applySide(),
            'closed_title' => 'Applications closed',
            'closed_text' => PageCopy::get('careers_closed_text'),
            'closed_action' => 'See open roles',
            'other_roles_heading' => 'Other open roles',
            'success_title' => PageCopy::get('careers_success_title'),
            'success_text' => PageCopy::get('careers_success_text'),
            'success_toast' => 'Your application has been sent.',
            'cv_success_title' => PageCopy::get('careers_cv_success_title'),
            'cv_success_text' => PageCopy::get('careers_cv_success_text'),
        ];
    }
}
