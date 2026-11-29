<x-admin::auth-layout title="Request sent" heading="Your request is in" intro="Thank you. An admin will review it shortly.">
    <div class="space-y-4 text-sm text-navy-700">
        <p>We have your details and the password you chose. Your account starts working <strong>as soon as an admin approves it</strong>, and we will e-mail you when that happens.</p>
        <p>Until then, signing in will show "waiting for approval".</p>
        <a href="{{ route('admin.login') }}" class="inline-block font-semibold text-river-700 hover:underline">Back to sign in</a>
    </div>
</x-admin::auth-layout>
