<?php

namespace Modules\Applications\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Core\Http\Requests\PublicFormRequest;
use Modules\Talent\Models\Talent;

/**
 * /talent/join: accepts Bangla or English text in every field.
 */
class TalentJoinRequest extends PublicFormRequest
{
    protected function formRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'institution' => ['required', 'string', 'max:160'],
            'discipline' => ['required', 'string', 'max:120'],
            'skills' => ['required', 'string', 'max:1000'],
            'portfolio' => ['nullable', 'string', 'max:3000'],
            'availability' => ['required', Rule::in(array_keys(Talent::AVAILABILITY))],
            'photo_consent' => ['nullable', 'boolean'],
            'consent' => ['accepted'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        $attributes = __('applications::talent.form.attributes');

        return is_array($attributes) ? $attributes : [];
    }
}
