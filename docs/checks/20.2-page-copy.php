<?php

/**
 * Phase 20.2 check: the prose of the catalogue, news, careers, FAQ, search, shortlist and newsletter pages is
 * read from Settings → Page copy (CMS-000, QA-CMS-01). Defaults equal the wording that was in code, an edit
 * shows on the site at once, optional and tokenised fields behave. Everything runs in a transaction that is
 * rolled back. Needs the demo data (`php artisan db:seed`).
 * Run: php artisan tinker --execute "require 'docs/checks/20.2-page-copy.php';"
 */

use App\Actions\Settings\UpdateSettings;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Models\Setting;
use App\Models\User;
use App\Support\Careers\CareersCopy;
use App\Support\Catalog\CatalogCopy;
use App\Support\News\NewsCopy;
use App\Support\Settings\Settings;
use App\Support\Settings\SettingsRegistry;
use App\Support\Shortlist\ShortlistCopy;
use App\Support\Site\FaqPageCopy;
use App\Support\Site\SearchCopy;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

$say = function (string $label, mixed $got, mixed $expect): void {
    echo ($got === $expect ? 'ok   ' : 'FAIL ').$label.': '.json_encode($got, JSON_UNESCAPED_UNICODE).($got === $expect ? '' : ' (expect '.json_encode($expect, JSON_UNESCAPED_UNICODE).')')."\n";
};

$group = SettingsRegistry::find('page_copy');
$defaults = [];
foreach ($group->fields() as $field) {
    $defaults[$field->key] = $field->default;
}

DB::beginTransaction();

try {
    Settings::flushMemo();
    $super = User::query()->where('email', 'super-admin@gemcon.test')->first() ?? User::query()->firstOrFail();
    $save = function (array $changes) use ($super, $group, $defaults): void {
        app(UpdateSettings::class)->handle($super, $group, [...$defaults, ...$changes]);
        Settings::flushMemo();
    };

    echo "-- 1. defaults read like the code did\n";
    $say('fields in the group', count($defaults), 79);
    $say('project enquiry text', CatalogCopy::project()['enquire_text'], 'Tell us what you are looking for and our sales team will call you back within one working day.');
    $say('listing title', CatalogCopy::listing()['listing']['title'], 'Projects in Bangladesh');
    $say('listing intro is null when empty', CatalogCopy::listing()['listing']['intro'], null);
    $say('closing CTA heading', CatalogCopy::listingCta()['data']['heading'], 'Not sure which project fits?');
    $say('closing CTA hotline link kept', str_starts_with(CatalogCopy::listingCta()['data']['secondary_cta']['url'], 'tel:'), true);
    $say('price on request', CatalogCopy::priceOnRequest(), 'Price on request');
    $say('segment text is one paragraph with its tokens', CatalogCopy::locations()['segment_template'], '<p>{count} {segment_lower} projects by Gemcon City in {area}, {city}, with sizes, prices and handover dates on each project page.</p>');
    $say('news default author', NewsCopy::defaultAuthor(), 'Gemcon City editorial team');
    $say('faq title feeds the breadcrumbs', FaqPageCopy::copy()['breadcrumbs'][count(FaqPageCopy::copy()['breadcrumbs']) - 1]['label'] ?? null, 'Frequently asked questions');
    $say('search empty text', SearchCopy::copy()['empty_body'], 'Check the spelling, or try a broader word such as an area name.');
    $say('compare intro', ShortlistCopy::copy()['compare_intro'], 'The key facts of up to three projects, side by side. Remove a project or add another at any time.');
    $say('careers side note links the HR address', CareersCopy::labels()['apply_side'], '<p>Only the HR team and the hiring manager see your application. Questions about a role? Email <a href="mailto:careers@gemconcity.com">careers@gemconcity.com</a>.</p>');

    echo "-- 2. an edit shows at once\n";
    $save([
        'cta_heading' => 'Ready when you are?',
        'listing_intro' => 'Every project in one place.',
        'project_price_on_request' => 'Ask for the price',
        'news_default_author' => 'The Gemcon team',
        'careers_email' => 'hr@example.com',
        'area_segment_text' => 'Find {count} {segment_lower} projects in {area} <b>now</b>.',
        'newsletter_invalid_title' => 'That link did not work',
    ]);
    $say('closing CTA heading', CatalogCopy::listingCta()['data']['heading'], 'Ready when you are?');
    $say('listing intro', CatalogCopy::listing()['listing']['intro'], 'Every project in one place.');
    $say('price on request (card text, shortlist table)', [CatalogCopy::priceOnRequest(), ShortlistCopy::copy()['price_on_request']], ['Ask for the price', 'Ask for the price']);
    $say('author', NewsCopy::defaultAuthor(), 'The Gemcon team');
    $say('careers address in the link', str_contains(CareersCopy::labels()['apply_side'], 'mailto:hr@example.com'), true);
    $say('segment text is escaped', CatalogCopy::locations()['segment_template'], '<p>Find {count} {segment_lower} projects in {area} &lt;b&gt;now&lt;/b&gt;.</p>');

    $response = app(Kernel::class)->handle(Request::create('http://localhost/newsletter/confirm/'.str_repeat('a', 40), 'GET'));
    $say('newsletter status page', [$response->getStatusCode(), str_contains($response->getContent(), 'That link did not work')], [200, true]);

    echo "-- 3. validation\n";
    $validate = function (array $values) use ($defaults): array {
        $request = new UpdateSettingsRequest;
        $request->setRouteResolver(fn () => new class
        {
            public function parameter(string $key, $default = null)
            {
                return 'page_copy';
            }
        });

        return array_keys(Validator::make(['values' => [...$defaults, ...$values]], $request->rules(), [], $request->attributes())->errors()->toArray());
    };
    $say('defaults are valid', $validate([]), []);
    $say('a required title cannot be blank', $validate(['cta_heading' => '']), ['values.cta_heading']);
    $say('a description over 170 characters is refused', $validate(['listing_description' => str_repeat('a', 171)]), ['values.listing_description']);
    $say('an unknown {token} is refused', $validate(['project_enquire_title' => 'Enquire about {area}']), ['values.project_enquire_title']);
    $say('the careers sentence must keep {email}', $validate(['careers_apply_side' => 'Write to us.']), ['values.careers_apply_side']);
    $say('the intro may be empty', $validate(['listing_intro' => '']), []);
} finally {
    DB::rollBack();
    Settings::bump();
}

echo 'ok   rollback left no page_copy rows ('.Setting::query()->where('group', 'page_copy')->count()." rows, expect 0)\n";
