<?php

namespace Modules\Publishing\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Core\Http\Requests\PublicFormRequest;
use Modules\Publishing\Models\ServiceRequest;

/** /hire form (WP6, spec section 5/6). */
class HireRequest extends PublicFormRequest
{
    protected function formRules(): array
    {
        return [
            'message' => ['required', 'string', 'min:20', 'max:3000'],
            'service' => ['nullable', 'string', Rule::exists('services', 'slug')->where('is_published', true)],
            'engagement_type' => ['required', Rule::in(array_keys(ServiceRequest::ENGAGEMENT_TYPES))],
            'budget_band' => ['nullable', Rule::in(array_keys(ServiceRequest::BUDGET_BANDS))],
            'timeline' => ['nullable', 'string', 'max:120'],
            'talent' => ['nullable', 'string', 'max:160', 'regex:/^[a-z0-9-]+$/'],
            'name' => ['required', 'string', 'max:120'],
            'organization' => ['nullable', 'string', 'max:160'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+\-\s().]{6,40}$/'],
            'consent' => ['accepted'],
        ];
    }

    public function attributes(): array
    {
        return ['message' => 'what you need', 'service' => 'service line', 'engagement_type' => 'engagement', 'budget_band' => 'budget'];
    }

    public function messages(): array
    {
        return parent::messages() + [
            'message.min' => 'Please tell us a little more (at least 20 characters).',
            'consent.accepted' => 'Please confirm we may use these details to reply to you.',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('hire').'#hire-form';
    }
}
