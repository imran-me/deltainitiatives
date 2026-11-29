<?php

namespace Modules\Talent\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Modules\Applications\Models\JoinApplication;
use Modules\Talent\Models\Talent;

/**
 * Converts a Join application into an unverified, private Talent profile.
 * An admin then adds photo, consent and verification in the Talent resource.
 */
class ConvertApplicationController extends Controller
{
    public function __invoke(JoinApplication $application): RedirectResponse
    {
        if ($application->talent_id && ($existing = Talent::query()->find($application->talent_id))) {
            return redirect()->route('admin.resources.edit', ['resource' => 'talents', 'id' => $existing->getKey()])
                ->with('success', 'This application was already converted.');
        }

        $talent = Talent::query()->create([
            'name_en' => $application->name,
            'email' => $application->email,
            'discipline' => $application->discipline ?: $application->department,
            'university' => $application->institution,
            'skills' => Talent::parseSkills((string) $application->skills),
            'portfolio' => is_array($application->portfolio) ? $application->portfolio : [],
            'availability' => 'project',
            'is_public' => false,
            'join_application_id' => $application->getKey(),
        ]);

        $application->forceFill([
            'talent_id' => $talent->getKey(),
            'converted_at' => now(),
            'status' => 'accepted',
        ])->save();

        audit('application.converted_to_talent', $application, "Converted {$application->reference()} ({$application->name}) to talent #{$talent->getKey()}");

        return redirect()->route('admin.resources.edit', ['resource' => 'talents', 'id' => $talent->getKey()])
            ->with('success', 'Talent profile created. Add photo, photo consent and verification before it goes public.');
    }
}
