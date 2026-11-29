<?php

namespace Modules\IdeaPortal\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Modules\IdeaPortal\Http\Requests\VerifyReceiptRequest;
use Modules\IdeaPortal\Models\IdeaSubmission;

/**
 * Public receipt check (/verify, /bn/verify). Enter an Idea ID:
 *  - consented, public ideas show title, author and recorded date;
 *  - private ideas reveal nothing unless the receipt fingerprint is given and matches.
 * Never shows the idea's content.
 */
class VerifyReceiptController extends Controller
{
    public function show(): View
    {
        return view('ideaportal::verify', ['result' => session('verify_result')]);
    }

    public function check(VerifyReceiptRequest $request): RedirectResponse
    {
        $data = $request->payload();
        $code = $data['code'];
        $fingerprint = $data['fingerprint'] ?? null;

        $idea = IdeaSubmission::query()
            ->where(fn ($q) => $q->where('public_code', $code)->orWhere('code', $code))
            ->with('authors:id,idea_submission_id,name')
            ->first();

        $result = ['code' => $code, 'found' => false];

        if ($idea) {
            $public = (bool) $idea->consent_to_publish && in_array($idea->stage, IdeaSubmission::PUBLIC_STAGES, true);
            $match = $fingerprint !== null ? hash_equals((string) $idea->fingerprint, $fingerprint) : null;

            // A private record is only acknowledged when the fingerprint proves the visitor holds the receipt.
            if ($public || $match === true) {
                $authors = $idea->authors->pluck('name')->filter()->join(', ') ?: (string) $idea->lead_name;
                $result = [
                    'code' => $idea->public_code ?: $idea->code,
                    'found' => true,
                    'public' => $public,
                    'title' => $public ? $idea->title : null,
                    'author' => $public ? $authors : null,
                    'time' => dhaka_time($idea->submitted_at, 'j M Y, g:i:s A'),
                    'match' => $match,
                ];
            } elseif ($match === false) {
                $result = array_merge($result, ['found' => true, 'private' => true, 'match' => false]);
            } else {
                $result = array_merge($result, ['found' => true, 'private' => true, 'match' => null]);
            }
        }

        return redirect()->to(localized_route('ideas.verify'))
            ->withInput($request->only('code', 'fingerprint'))
            ->with('verify_result', $result);
    }
}
