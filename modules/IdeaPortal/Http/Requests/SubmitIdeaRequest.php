<?php

namespace Modules\IdeaPortal\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Core\Http\Requests\PublicFormRequest;

/**
 * The 8-screen Real-Problem form (spec §5): problem · who has it · evidence ·
 * idea · who pays · who implements · rough cost · you. Every text field accepts Bangla.
 * No team-size / contest-stage fields. Up to three private supporting files.
 * Turnstile, honeypot and time-trap come from PublicFormRequest.
 */
class SubmitIdeaRequest extends PublicFormRequest
{
    protected function formRules(): array
    {
        $files = config('ideaportal.files');

        return [
            'problem' => ['required', 'string', 'min:20', 'max:2000'],
            'problem_owner' => ['required', 'string', 'max:1000'],
            'evidence' => ['required', 'string', 'max:2000'],
            'title' => ['required', 'string', 'max:120'],
            'solution' => ['required', 'string', 'min:20', 'max:2000'],
            'sector' => ['nullable', Rule::in(array_keys((array) config('core.taxonomy.sectors', [])))],
            'who_pays' => ['required', 'string', 'max:1000'],
            'implementer' => ['required', 'string', 'max:1000'],
            'cost_to_try' => ['required', 'string', 'max:255'],
            'lead_name' => ['required', 'string', 'max:120'],
            'lead_email' => ['required', 'email:rfc', 'max:255'],
            'institution' => ['required', 'string', 'max:160'],
            'consent_to_publish' => ['nullable', 'boolean'],
            'agreement' => ['accepted'],
            'files' => ['nullable', 'array', 'max:'.$files['max']],
            'files.*' => ['file', 'mimes:'.implode(',', $files['mimes']), 'max:'.$files['max_kb']],
        ];
    }

    /** Validated data mapped onto SubmissionService's payload (answers keys + Real-Problem columns). */
    public function payload(): array
    {
        $data = parent::payload();
        unset($data['files']);

        $data['summary'] = \Illuminate\Support\Str::limit(trim((string) ($data['problem'] ?? '')), 277);
        $data['consent_to_publish'] = $this->boolean('consent_to_publish');
        $data['team_size'] = null;

        return $data;
    }

    public function attributes(): array
    {
        $f = fn (string $key) => __('ideaportal::ideas.submit.fields.'.$key);

        return [
            'problem' => $f('problem'),
            'problem_owner' => $f('problem_owner'),
            'evidence' => $f('evidence'),
            'title' => $f('title'),
            'solution' => $f('solution'),
            'sector' => $f('sector'),
            'who_pays' => $f('who_pays'),
            'implementer' => $f('implementer'),
            'cost_to_try' => $f('cost_to_try'),
            'lead_name' => $f('lead_name'),
            'lead_email' => $f('lead_email'),
            'institution' => $f('institution'),
            'files' => $f('files'),
            'files.*' => $f('files'),
            'agreement' => $f('agreement_link'),
        ];
    }

    public function messages(): array
    {
        $messages = array_merge(parent::messages(), [
            'agreement.accepted' => __('ideaportal::portal.validation.accepted'),
            'files.max' => __('ideaportal::portal.form.files_too_many', ['count' => config('ideaportal.files.max')]),
        ]);

        if (app()->getLocale() === 'bn') {
            $v = fn (string $key) => __('ideaportal::portal.validation.'.$key);
            $messages += [
                'required' => $v('required'),
                'email' => $v('email'),
                'in' => $v('in'),
                'mimes' => $v('mimes'),
                'file' => $v('file'),
                'uploaded' => $v('uploaded'),
                'max' => ['string' => $v('max_string'), 'numeric' => $v('max_numeric'), 'file' => $v('max_file'), 'array' => $v('max_array')],
                'min' => ['string' => $v('min_string'), 'numeric' => $v('min_numeric'), 'file' => $v('min_numeric'), 'array' => $v('min_numeric')],
            ];
        }

        return $messages;
    }
}
