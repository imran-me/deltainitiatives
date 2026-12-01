{{-- {{-- 2. PUBLIC feed profile: its own panel, colour, label, form and button --}}
<x-admin::panel title="Public feed profile" description="Anyone on the internet can see this beside your posts and comments." class="profile-public" id="public-profile">
    <x-slot:actions><span class="profile-scope" data-scope="public"><x-icon name="globe" class="size-3.5" /> Public</span></x-slot:actions>

    <form method="POST" action="{{ route('admin.profile.public') }}" enctype="multipart/form-data" class="space-y-4" data-guard data-photo-form>
        @csrf
        <div class="profile-preview">
            <x-staff-avatar :user="$user" size="lg" public eager data-photo-preview />
            <div>
                <p class="text-xs font-semibold text-navy-600">How everyone sees you</p>
                <p class="font-semibold text-navy-900">{{ $user->name }}</p>
                <p class="text-sm text-navy-600">{{ $user->public_headline ?: 'No headline yet' }}</p>
            </div>
        </div>
        <x-form.input name="headline" label="Headline" :value="$user->public_headline" maxlength="120" bag="publicProfile" hint="For example: Researcher, Dhaka" />
        <div>
            <label for="public-photo" class="field-label">Public photo (anyone can see it)</label>
            <input id="public-photo" type="file" name="public_photo" accept="{{ $accept }}" class="field-control mt-2" aria-describedby="public-photo-hint public-photo-error" @if($errors->publicProfile->has('public_photo')) aria-invalid="true" @endif data-photo-input>
            <p id="public-photo-hint" class="mt-2 text-sm field-hint">JPG, PNG or WebP, up to 8 MB. {{ $staff ? 'This does not change your staff photo. Your e-mail and phone are never shown.' : 'Your e-mail is never shown.' }}</p>
            <p id="public-photo-error" class="field-error mt-2" role="alert" data-photo-error @if(! $errors->publicProfile->has('public_photo')) hidden @endif>{{ $errors->publicProfile->first('public_photo') }}</p>
        </div>
        @if($user->public_photo_path)
            <label class="flex min-h-11 items-center gap-3 text-sm text-navy-800"><input type="checkbox" name="remove_public_photo" value="1" class="size-5 accent-river-600" data-photo-remove> Remove my public photo</label>
        @endif
        <p class="text-sm font-semibold text-navy-800" role="status" data-photo-status></p>
        <x-button variant="primary" size="sm">Save public profile</x-button>
    </form>
</x-admin::panel>
