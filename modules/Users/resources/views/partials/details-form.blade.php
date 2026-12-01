{{-- The password box shows only when the e-mail changes. Without JavaScript it always shows. The server still checks. --}}
<form method="POST" action="{{ route('admin.profile.update') }}" class="space-y-5" data-guard data-email-form>
    @csrf @method('PUT')
    <x-form.input name="name" label="Full name" :value="$user->name" required autocomplete="name" maxlength="120" bag="details" :hint="$staff ? 'Also shown on your public profile.' : null" />
    @if($staff)
        <x-form.input name="title" label="Title" :value="$user->title" autocomplete="organization-title" maxlength="120" bag="details" />
        <x-form.input name="phone" type="tel" label="Phone" :value="$user->phone" autocomplete="tel" maxlength="40" bag="details" hint="Only signed-in staff can see it." />
    @endif
    <x-form.input name="email" type="email" label="E-mail" :value="$user->email" required autocomplete="email" bag="details" data-email-input data-saved="{{ $user->email }}" />
    <div data-email-password @if($errors->details->has('current_password')) data-has-error @endif>
        <x-form.input name="current_password" type="password" label="Current password" autocomplete="current-password" id="email_current_password" :optional-label="false" bag="details" hint="Needed only when you change your e-mail." />
    </div>
    <x-button variant="dark" size="sm" icon-left="check">{{ $staff ? 'Save staff details' : 'Save account' }}</x-button>
</form>
