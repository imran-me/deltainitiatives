<x-admin::auth-layout title="Request access" heading="Request access to the admin panel" intro="For Delta Initiatives board members and team. Choose your own password now; it starts working as soon as an admin approves your request.">
    <form method="POST" action="{{ route('admin.register.store') }}" class="space-y-5" data-guard>
        @csrf
        <div class="hidden" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
        <x-form.input name="name" label="Full name" required autocomplete="name" autofocus :optional-label="false" />
        <x-form.input name="email" type="email" label="E-mail" required autocomplete="email" :optional-label="false" hint="Use the address you check — your approval e-mail goes here." />
        <div class="grid gap-5 sm:grid-cols-2">
            <x-form.input name="phone" type="tel" label="Phone" autocomplete="tel" />
            <x-form.input name="title" label="Position / title" placeholder="e.g. Co-founder, Finance" />
        </div>
        <div>
            <label for="requested_role" class="block text-sm font-medium text-navy-800">I am joining as <span class="text-red-600">*</span></label>
            <select id="requested_role" name="requested_role" required class="field-control">
                @foreach($roles as $key => $label)<option value="{{ $key }}" @selected(old('requested_role', $suggested ?? 'member') === $key)>{{ $label }}</option>@endforeach
            </select>
            @error('requested_role')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
        </div>
        <x-form.textarea name="request_note" label="Note for the admins" rows="2" placeholder="Who invited you, or what you will work on" />
        <x-form.input name="password" type="password" label="Choose a password" required autocomplete="new-password" :optional-label="false"
                      hint="{{ app()->isProduction() ? 'At least 12 characters with upper and lower case letters, a number and a symbol.' : 'At least 10 characters with upper and lower case letters and a number.' }}" />
        <x-form.input name="password_confirmation" type="password" label="Repeat the password" required autocomplete="new-password" :optional-label="false" />
        <x-turnstile />
        <x-button variant="dark" class="w-full" icon="arrow-right" data-loading-text="Sending…">Send my request</x-button>
        <p class="text-center text-sm text-navy-600">Already approved? <a href="{{ route('admin.login') }}" class="font-semibold text-river-700 hover:underline">Sign in</a></p>
    </form>
</x-admin::auth-layout>
