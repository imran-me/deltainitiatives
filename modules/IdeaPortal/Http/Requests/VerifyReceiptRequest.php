<?php

namespace Modules\IdeaPortal\Http\Requests;

use Modules\Core\Http\Requests\PublicFormRequest;

/** /verify: Idea ID required; fingerprint optional (needed to confirm a private record). */
class VerifyReceiptRequest extends PublicFormRequest
{
    protected function formRules(): array
    {
        return [
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z]{2}-[A-Za-z0-9]+-[0-9]{4}$/'],
            'fingerprint' => ['nullable', 'string', 'regex:/^[A-Fa-f0-9]{64}$/'],
        ];
    }

    public function attributes(): array
    {
        return [
            'code' => __('ideaportal::ideas.verify.code'),
            'fingerprint' => __('ideaportal::ideas.verify.fingerprint'),
        ];
    }

    public function messages(): array
    {
        $bn = app()->getLocale() === 'bn';

        return array_merge(parent::messages(), [
            'code.regex' => $bn ? 'আইডিয়া আইডি দেখতে DI-2026-0001 এর মতো।' : 'An Idea ID looks like DI-2026-0001.',
            'fingerprint.regex' => $bn ? 'ফিঙ্গারপ্রিন্ট ঠিক ৬৪ অক্ষরের (0–9 ও a–f)।' : 'A fingerprint is exactly 64 characters (0–9 and a–f).',
        ]);
    }

    protected function prepareForValidation(): void
    {
        $fp = mb_strtolower(preg_replace('/\s+/', '', (string) $this->input('fingerprint')) ?? '');

        $this->merge([
            'code' => mb_strtoupper(trim((string) $this->input('code'))),
            'fingerprint' => $fp === '' ? null : $fp,
        ]);
    }
}
