<?php

namespace App\Support\Seo\JsonLd;

use Spatie\SchemaOrg\FAQPage;
use Spatie\SchemaOrg\Schema;

/**
 * SEO-SD-012: one `FAQPage` for the questions a page shows (the FAQ page, or every `faq` block of a
 * builder page). Google shows no rich result for it; the markup stays for semantics.
 */
final class FaqNode
{
    /**
     * @param  list<array<string, mixed>>  $items  `question` and `answer` (sanitised HTML)
     */
    public static function make(array $items): ?FAQPage
    {
        $questions = [];

        foreach ($items as $item) {
            $question = trim((string) ($item['question'] ?? ''));
            $answer = trim((string) ($item['answer'] ?? ''));

            if ($question !== '' && $answer !== '') {
                $questions[] = Schema::question()->name($question)->acceptedAnswer(Schema::answer()->text($answer));
            }
        }

        return $questions === [] ? null : Schema::fAQPage()->mainEntity($questions);
    }
}
