<?php

namespace Modules\Applications\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Modules\Applications\Http\Requests\TalentJoinRequest;
use Modules\Applications\Mail\ApplicationReceived;
use Modules\Applications\Mail\NewApplicationAlert;
use Modules\Applications\Models\JoinApplication;
use Modules\Talent\Models\Talent;
use Throwable;

/**
 * /talent/join (EN) and /bn/talent/join: stores a type=talent JoinApplication.
 * An admin later converts it into a Talent profile.
 */
class TalentJoinController extends Controller
{
    public function create(): View
    {
        return view('applications::talent-join');
    }

    public function store(TalentJoinRequest $request): RedirectResponse
    {
        $data = $request->payload();

        $application = JoinApplication::query()->create([
            'type' => 'talent',
            'role' => null,
            'name' => trim($data['name']),
            'email' => mb_strtolower(trim($data['email'])),
            'institution' => trim($data['institution']),
            'discipline' => trim($data['discipline']),
            'skills' => trim($data['skills']),
            'portfolio' => Talent::parsePortfolio((string) ($data['portfolio'] ?? '')),
            'availability' => $data['availability'], // project | monthly | busy
            'motivation' => null,
            'admin_notes' => 'Talent application. Photo consent ticked: '.(! empty($data['photo_consent']) ? 'yes' : 'no').'.',
            'locale' => app()->getLocale(),
            'consent_at' => now(),
            'status' => 'new',
            'ip_address' => $request->ip(),
        ]);

        try {
            Mail::to($application->email, $application->name)->queue(new ApplicationReceived($application));
            Mail::to(setting('contact_email'))->queue(new NewApplicationAlert($application));
        } catch (Throwable $e) {
            report($e);
        }

        return redirect()->to(localized_route('talent.join').'#apply')
            ->with('talent_reference', $application->reference());
    }
}
