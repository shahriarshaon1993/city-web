<?php

namespace App\Support\Settings\Definitions;

use App\Support\Settings\Field;
use App\Support\Settings\SettingsGroup;

/**
 * Settings → Page copy (CMS-000, QA-CMS-01): the prose of the pages that are not builder pages — intros,
 * search-engine descriptions, empty-state texts, enquiry promises and the closing call-to-action. Headings
 * of fixed sections, tab names and button labels stay in code (CMS-000a). The defaults are the wording that
 * was written into `CatalogCopy`, `NewsCopy`, `CareersCopy`, `ShortlistCopy`, `FaqPageCopy`, `SearchCopy` and
 * `NewsletterController`; those classes now read their prose from here through `PageCopy`.
 */
final class PageCopyGroups
{
    /**
     * @return list<SettingsGroup>
     */
    public static function all(): array
    {
        return [self::pageCopy()];
    }

    private static function pageCopy(): SettingsGroup
    {
        return new SettingsGroup('page_copy', 'Page copy', 'The introductions, search descriptions, empty-state texts and promises on the project, area, news, careers, FAQ, search, shortlist and newsletter pages.', 'Site', SettingsGroup::MANAGE, [
            'Project pages' => [
                self::text('project_enquire_title', 'Enquiry panel title', 'Enquire about {project}', 70, ['project']),
                self::long('project_enquire_text', 'Enquiry panel text', 'Tell us what you are looking for and our sales team will call you back within one working day.', 200),
                self::text('project_visit_title', 'Site visit panel title', 'Book a site visit to {project}', 70, ['project']),
                self::long('project_visit_text', 'Site visit panel text', 'Pick a day and time that suits you; our sales team confirms the visit by phone. Video visits are available for buyers abroad.', 200),
                self::text('project_brochure_title', 'Brochure panel title', 'Download the {project} brochure', 70, ['project']),
                self::long('project_brochure_text', 'Brochure panel text', 'Leave your name and phone number and the download starts at once.', 200),
                self::text('project_dialog_alternative', 'Enquiry window: other ways to reach us', 'Prefer to talk now?', 70),
                self::text('project_price_on_request', 'Text instead of a hidden price', 'Price on request', 40)
                    ->help('Shown wherever a project has no public price.'),
                self::text('project_sales_name', 'Sales contact name', 'Gemcon sales team', 60)
                    ->help('The name beside the phone and WhatsApp buttons of the enquiry panel.'),
            ],
            'Project list' => [
                self::text('listing_title', 'Page title', 'Projects in Bangladesh', 70),
                self::long('listing_intro', 'Intro', '', 400, required: false)
                    ->help('Optional. Shown under the page title when filled in.'),
                self::long('listing_description', 'Search-engine description', 'Browse every Gemcon City project: apartments, commercial spaces and land in Dhaka and Chattogram. Filter by area, size, bedrooms, price and status.', 170, help: 'The grey text under the title in Google. Aim for 120–160 characters; the limit is 170.'),
                self::text('listing_empty_title', 'No results: title', 'No projects match these filters', 70),
                self::long('listing_empty_body', 'No results: text', 'Try fewer filters or a wider size or price range. Here are our newest projects in the meantime.', 200),
            ],
            'Locations and areas' => [
                self::text('locations_title', 'Locations page title', 'Locations', 70),
                self::long('locations_intro', 'Locations page intro', 'We build in the neighbourhoods people want to live and work in, from established addresses like Gulshan and Dhanmondi to growing towns in the north and east of Dhaka and the hills of Chattogram. Choose an area to see its projects, prices and what it is like to live there.', 400),
                self::long('locations_description', 'Locations page search-engine description', 'Explore Gemcon City projects by location: apartments, commercial spaces and land in Dhaka, Chattogram and Narayanganj, area by area.', 170, help: 'Aim for 120–160 characters; the limit is 170.'),
                self::text('area_title', 'Area page title', 'Flats and commercial spaces in {area}', 70, ['area'])
                    ->help('{area} is replaced by the area name.'),
                self::text('area_segment_title', 'Area and project type page title', '{segment} in {area}', 70, ['segment', 'area'])
                    ->help('{segment} is the project type, {area} the area name.'),
                self::long('area_segment_text', 'Area and project type page text', '{count} {segment_lower} projects by Gemcon City in {area}, {city}, with sizes, prices and handover dates on each project page.', 300, ['count', 'segment_lower', 'area', 'city'])
                    ->help('{count} projects, {segment_lower} the project type in lower case, {area} and {city}.'),
                self::text('area_empty_title', 'Area without projects: title', 'No projects in {area} yet', 70, ['area']),
                self::long('area_empty_body', 'Area without projects: text', 'We are not building here at the moment. Here are our newest projects in other areas.', 200),
            ],
            'Closing call-to-action' => [
                self::text('cta_heading', 'Heading', 'Not sure which project fits?', 70)
                    ->help('The dark band at the bottom of the project list, project, area and locations pages.'),
                self::long('cta_text', 'Text', 'Tell us your budget, preferred area and timeline, and our sales team will shortlist projects for you.', 200),
                self::text('cta_primary_label', 'Main button', 'Talk to our team', 30),
                self::text('cta_secondary_label', 'Second button (calls the hotline)', 'Call the hotline', 30),
            ],
            'News' => [
                self::text('news_title', 'News page title', 'News and insights', 70),
                self::long('news_intro', 'News page intro', 'Construction updates, buying guides and announcements from Gemcon City Limited.', 300),
                self::long('news_description', 'News page search-engine description', 'Construction progress, buying guides, events and announcements from Gemcon City Limited, a Bangladeshi real-estate developer.', 170, help: 'Aim for 120–160 characters; the limit is 170.'),
                self::text('news_tag_intro', 'Tag page intro', 'Articles tagged {tag}.', 160, ['tag']),
                self::text('news_tag_description', 'Tag page search-engine description', 'Gemcon City articles tagged {tag}.', 170, ['tag']),
                self::long('news_empty_body', 'Empty section text', 'Nothing has been published in this section. Read all of our news instead.', 200),
                self::text('news_newsletter_heading', 'Sign-up box heading', 'Construction updates and buying guides, once a month', 90),
                self::long('news_newsletter_text', 'Sign-up box text', 'New launches, progress photos and plain-language guides. No spam, unsubscribe any time.', 200),
                self::text('news_rss_title', 'RSS feed title', 'Gemcon City news', 70),
                self::text('news_default_author', 'Author shown when none is chosen', 'Gemcon City editorial team', 60),
            ],
            'Careers' => [
                self::text('careers_title', 'Careers page title', 'Careers at Gemcon City', 70),
                self::long('careers_description', 'Careers page search-engine description', 'Open roles at Gemcon City Limited in sales, engineering, architecture, finance and marketing. Apply online with your CV.', 170, help: 'Aim for 120–160 characters; the limit is 170.'),
                self::long('careers_no_match_body', 'No roles match the filters: text', 'Try another department or location, or see every open role.', 200),
                self::text('careers_no_openings_title', 'No open roles: title', 'No openings right now', 70),
                self::long('careers_no_openings_body', 'No open roles: text', 'We have no open roles at the moment, but we are always glad to meet good people. Send us your CV and we will contact you when a role fits.', 300),
                self::long('careers_cv_intro', 'Open CV form: intro', 'Tell us a little about yourself and attach your CV. The HR team reads every application and keeps it on file for twelve months.', 300),
                self::long('careers_apply_intro', 'Application form: intro', 'Fill in your details and attach your CV. You will hear from the HR team within ten working days if your application is shortlisted.', 300),
                Field::email('careers_email', 'HR email address')->required()->default('careers@gemconcity.com')
                    ->help('Used in the sentence below and shown to applicants who have questions.'),
                self::long('careers_apply_side', 'Application form: side note', 'Only the HR team and the hiring manager see your application. Questions about a role? Email {email}.', 300, ['email'], ['email'])
                    ->help('{email} becomes a link to the HR email address above.'),
                self::long('careers_closed_text', 'Closed role: text', 'This role stopped taking applications on {date}.', 200, ['date']),
                self::text('careers_success_title', 'Application sent: title', 'Thank you, we have your application', 70),
                self::long('careers_success_text', 'Application sent: text', 'The HR team reads every application. If yours is shortlisted, we will contact you within ten working days.', 300),
                self::text('careers_cv_success_title', 'CV sent: title', 'Thank you, we have your CV', 70),
                self::long('careers_cv_success_text', 'CV sent: text', 'We keep it on file for twelve months and will contact you when a role fits.', 300),
            ],
            'FAQ page' => [
                self::text('faq_title', 'Page title', 'Frequently asked questions', 70),
                self::long('faq_intro', 'Intro', 'Answers about buying, payments, documents and life after handover. Search, or pick a topic.', 300),
                self::long('faq_description', 'Search-engine description', 'Answers to common questions about buying property with Gemcon City Limited: booking, payment plans, home loans, land titles, registration and after-sales service.', 170, help: 'Aim for 120–160 characters; the limit is 170.'),
                self::long('faq_empty_body', 'No match: text', 'Try another word, or ask us directly.', 200),
                self::text('faq_cta_heading', 'Closing band heading', 'Still have questions?', 70),
                self::long('faq_cta_text', 'Closing band text', 'Our team answers by phone, WhatsApp or email, usually within one working day.', 200),
                self::text('faq_cta_label', 'Closing band main button', 'Contact us', 30),
            ],
            'Site search' => [
                self::long('search_description', 'Search-engine description', 'Search Gemcon City projects, news and pages.', 170),
                self::long('search_empty_body', 'No results: text', 'Check the spelling, or try a broader word such as an area name.', 200),
            ],
            'Shortlist and compare' => [
                self::text('shortlist_title', 'Shortlist page title', 'Your shortlist', 70),
                self::long('shortlist_description', 'Shortlist search-engine description', 'The projects you saved on this device.', 170),
                self::long('shortlist_note', 'Shortlist note', 'Saved on this device only. Clearing your browser data removes the list.', 200),
                self::text('shortlist_empty_title', 'Empty shortlist: title', 'Nothing saved yet', 70),
                self::long('shortlist_empty_body', 'Empty shortlist: text', 'Tap the heart on any project to keep it here and compare it later.', 200),
                self::long('shortlist_unavailable_body', 'Browser cannot save: text', 'Your browser does not allow this site to save data, so the shortlist cannot be kept. Private browsing often causes this.', 300),
                self::text('shortlist_enquire_title', 'Enquiry form title', 'Enquire about your shortlist', 70),
                self::long('shortlist_enquire_text', 'Enquiry form text', 'Choose the projects you want to hear about. Our sales team calls you back within one working day.', 200),
                self::long('shortlist_compare_hint', 'Compare hint', 'Tick “Compare” on two or three projects to compare them.', 200),
                self::text('compare_title', 'Compare page title', 'Compare projects', 70),
                self::long('compare_description', 'Compare search-engine description', 'Compare up to three Gemcon City projects side by side.', 170),
                self::long('compare_intro', 'Compare page intro', 'The key facts of up to three projects, side by side. Remove a project or add another at any time.', 300),
                self::text('compare_empty_title', 'Nothing to compare: title', 'Choose projects to compare', 70),
                self::long('compare_empty_body', 'Nothing to compare: text', 'Tick “Compare” on two or three project cards, then open the comparison from the bar at the bottom of the screen.', 300),
            ],
            'Newsletter confirmation pages' => [
                self::text('newsletter_confirmed_title', 'Subscription confirmed: title', 'Subscription confirmed', 70),
                self::long('newsletter_confirmed_message', 'Subscription confirmed: text', 'Thank you. You will now receive project updates from us.', 200),
                self::text('newsletter_unsubscribed_title', 'Unsubscribed: title', 'You are unsubscribed', 70),
                self::long('newsletter_unsubscribed_message', 'Unsubscribed: text', 'We will not send you project updates any more.', 200),
                self::text('newsletter_invalid_title', 'Link not valid: title', 'This link is not valid', 70),
                self::long('newsletter_invalid_message', 'Link not valid: text', 'It may be mistyped or no longer in use. You can sign up again from the footer of any page.', 200),
            ],
        ], [
            'Project pages' => 'Texts beside the enquiry, site visit and brochure forms of every project page. {project} is replaced by the project name.',
            'Project list' => 'The Projects page.',
            'Closing call-to-action' => 'The dark band that closes the project list, project, area and locations pages.',
            'Newsletter confirmation pages' => 'Shown after someone follows the link in the subscription email.',
        ]);
    }

    /**
     * @param  list<string>  $tokens
     */
    private static function text(string $key, string $label, string $default, int $max, array $tokens = []): Field
    {
        $field = Field::text($key, $label)->required()->max($max)->default($default);

        return $tokens === [] ? $field : $field->tokens($tokens);
    }

    /**
     * @param  list<string>  $tokens
     * @param  list<string>  $requiredTokens
     */
    private static function long(string $key, string $label, string $default, int $max, array $tokens = [], array $requiredTokens = [], bool $required = true, ?string $help = null): Field
    {
        $field = Field::textarea($key, $label)->max($max)->rows($max > 250 ? 4 : 3)->default($default);

        if ($required) {
            $field->required();
        }

        if ($tokens !== []) {
            $field->tokens($tokens, $requiredTokens);
        }

        return $help === null ? $field : $field->help($help);
    }
}
