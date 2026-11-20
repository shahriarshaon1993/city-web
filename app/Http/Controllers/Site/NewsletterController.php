<?php

namespace App\Http\Controllers\Site;

use App\Actions\Newsletter\ConfirmNewsletterSubscription;
use App\Actions\Newsletter\SubscribeToNewsletter;
use App\Actions\Newsletter\UnsubscribeFromNewsletter;
use App\Http\Controllers\Controller;
use App\Http\Requests\Site\NewsletterRequest;
use App\Support\Leads\LeadContext;
use App\Support\Seo\SeoData;
use App\Support\Settings\PageCopy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * `POST /newsletter` (footer, article): validate, call the Action, go back. The form shows its own
 * inline success state (TOAST-07). `GET /newsletter/confirm|unsubscribe/{token}` are the links in
 * the mails; they answer with a small status page, `noindex,nofollow`.
 */
class NewsletterController extends Controller
{
    public function store(NewsletterRequest $request, SubscribeToNewsletter $subscribe): RedirectResponse
    {
        $subscribe->handle(
            $request->validated('email'),
            $request->validated('source_url'),
            LeadContext::fromRequest($request),
        );

        return back();
    }

    public function confirm(Request $request, string $token, ConfirmNewsletterSubscription $confirm): Response
    {
        return $this->status($request, $confirm->handle($token) ? 'confirmed' : 'invalid');
    }

    public function unsubscribe(Request $request, string $token, UnsubscribeFromNewsletter $unsubscribe): Response
    {
        return $this->status($request, $unsubscribe->handle($token) ? 'unsubscribed' : 'invalid');
    }

    private function status(Request $request, string $state): Response
    {
        // The wording is Settings → Page copy → Newsletter confirmation pages (CMS-000).
        $copy = ['title' => PageCopy::get("newsletter_{$state}_title"), 'message' => PageCopy::get("newsletter_{$state}_message")];

        return Inertia::render('Site/NewsletterStatus', [
            'state' => $state,
            'title' => $copy['title'],
            'message' => $copy['message'],
            'seo' => SeoData::page($copy['title'])->noindex(follow: false)->toArray($request),
        ]);
    }
}
