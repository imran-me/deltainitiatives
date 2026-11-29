<?php

namespace Modules\IdeaPortal\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Modules\Core\Services\SettingsService;
use Modules\IdeaPortal\Http\Requests\SubmitIdeaRequest;
use Modules\IdeaPortal\Services\SubmissionService;

/**
 * Public Idea Portal: /submit-an-idea and /bn/submit-an-idea (8-screen Real-Problem form).
 */
class IdeaSubmissionController extends Controller
{
    public function create(SettingsService $settings): View
    {
        $locale = app()->getLocale() === 'bn' ? 'bn' : 'en';

        return view('ideaportal::create', [
            'open' => $settings->bool('ideas_open', true),
            'sectors' => collect((array) config('core.taxonomy.sectors', []))->map(fn ($s) => $s[$locale] ?? $s['en'] ?? '')->all(),
            'files' => config('ideaportal.files'),
        ]);
    }

    public function store(SubmitIdeaRequest $request, SubmissionService $service, SettingsService $settings): RedirectResponse
    {
        if (! $settings->bool('ideas_open', true)) {
            return redirect()->to(localized_route('ideas.create'))->with('error', __('ideaportal::ideas.submit.closed_title'));
        }

        $idea = $service->submit($request->payload(), $request->file('files') ?? [], $request);

        return redirect()->to(localized_route('ideas.received'))->with('idea_receipt', [
            'code' => $idea->public_code ?: $idea->code,
            'title' => $idea->title,
            'submitted_at' => $idea->submitted_at->toIso8601String(),
            'fingerprint' => $idea->fingerprint,
            'email' => $idea->lead_email,
        ]);
    }

    /** Shows the receipt once, straight after submitting. No ID in the URL, so nothing to enumerate. */
    public function received(): View|RedirectResponse
    {
        $receipt = session('idea_receipt');

        if (! is_array($receipt) || empty($receipt['code'])) {
            return redirect()->to(localized_route('ideas.create'));
        }

        return view('ideaportal::received', [
            'receipt' => $receipt,
            // OWNER: set the reply promise (spec §10.6) as setting "idea_reply_days"; until then a generic line shows.
            'replyDays' => (int) setting('idea_reply_days', 0),
        ]);
    }
}
