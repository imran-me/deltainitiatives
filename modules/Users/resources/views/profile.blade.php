{{-- One page for everything about you. The PRIVATE staff photo and the PUBLIC feed photo never share a panel, form or preview. --}}
<x-admin::layout title="Your profile">
    @php
        $staff = $user->hasPermission('dashboard.view');
        $locked = (bool) $user->must_change_password;
        $accept = 'image/jpeg,image/png,image/webp';
    @endphp

    <x-admin::page-header title="Your profile" :description="$locked ? 'Choose a new password to continue.' : 'Signed in as '.$user->roleLabel().'.'">
        @if(! $staff && ! $locked)
            <x-button :href="route('feed.index')" variant="outline" size="sm" icon-left="arrow-left">Back to the feed</x-button>
        @endif
    </x-admin::page-header>

    <div @class(['grid items-start gap-6', 'lg:grid-cols-2' => ! $locked, 'max-w-xl' => $locked]) data-profile-page>
        @unless($locked)
            @if($staff)
                {{-- 1. PRIVATE staff profile --}}
                <x-admin::panel title="Staff profile" description="Your photo, title and phone are only for signed-in staff.">
                    <x-slot:actions><span class="profile-scope" data-scope="private"><x-icon name="lock" class="size-3.5" /> Staff only</span></x-slot:actions>

                    <form method="POST" action="{{ route('admin.profile.photo') }}" enctype="multipart/form-data" class="space-y-4" data-guard data-photo-form>
                        @csrf
                        <div class="profile-preview">
                            <x-staff-avatar :user="$user" size="xl" eager data-photo-preview />
                            <div>
                                <p class="text-xs font-semibold text-navy-600">How your team sees you</p>
                                <p class="font-semibold text-navy-900">{{ $user->name }}</p>
                                <p class="text-sm text-navy-600">{{ $user->title ?: $user->roleLabel() }}</p>
                            </div>
                        </div>
                        <div>
                            <label for="staff-photo" class="field-label">Staff photo (private)</label>
                            <input id="staff-photo" type="file" name="photo" accept="{{ $accept }}" class="field-control mt-2" aria-describedby="staff-photo-hint staff-photo-error" @if($errors->staffPhoto->has('photo')) aria-invalid="true" @endif data-photo-input>
                            <p id="staff-photo-hint" class="mt-2 text-sm field-hint">JPG, PNG or WebP, up to 8 MB. We crop it to a square. It never appears on the public feed.</p>
                            <p id="staff-photo-error" class="field-error mt-2" role="alert" data-photo-error @if(! $errors->staffPhoto->has('photo')) hidden @endif>{{ $errors->staffPhoto->first('photo') }}</p>
                        </div>
                        @if($user->photo_path)
                            <label class="flex min-h-11 items-center gap-3 text-sm text-navy-800"><input type="checkbox" name="remove_photo" value="1" class="size-5 accent-river-600" data-photo-remove> Remove my staff photo</label>
                        @endif
                        <p class="text-sm font-semibold text-navy-800" role="status" data-photo-status></p>
                        <x-button variant="dark" size="sm">Save staff photo</x-button>
                    </form>

                    <div class="mt-6 border-t border-navy-100 pt-6">
                        @include('users::partials.details-form', ['staff' => true])
                    </div>
                </x-admin::panel>
            @endif

            @unless($staff)
                @include('users::partials.public-profile')
            @endunless
        @endunless

        {{-- Right column on a computer. On a phone everything stacks in this order. --}}
        <div class="grid gap-6">
        @unless($locked)
            @if($staff)
                @include('users::partials.public-profile')
            @else
                <x-admin::panel title="Your account" description="Your name appears on your posts. Your e-mail stays private.">
                    @include('users::partials.details-form', ['staff' => false])
                </x-admin::panel>
            @endif
        @endunless

        {{-- 3. Password (the only panel at first sign-in) --}}
        <x-admin::panel title="Password" :description="$locked ? 'Enter your current password, then choose a new one.' : 'Changing it signs you out on your other devices.'">
            <form method="POST" action="{{ route('admin.profile.password') }}" class="space-y-5" data-guard>
                @csrf @method('PUT')
                <x-form.input name="current_password" type="password" label="Current password" required autocomplete="current-password" id="pw_current" bag="password" />
                <x-form.input name="password" type="password" label="New password" required autocomplete="new-password" bag="password" hint="At least 12 characters, with upper- and lower-case letters, a number and a symbol." />
                <x-form.input name="password_confirmation" type="password" label="New password again" required autocomplete="new-password" bag="password" />
                <x-button variant="dark" size="sm" icon-left="key-round">Change password</x-button>
            </form>
        </x-admin::panel>

        @if($staff && ! $locked)
            <x-admin::panel title="Alerts and phone app" description="Get alerts on this device, or add Delta to your phone.">
                <x-button :href="route('admin.notifications.index').'#push-panel'" variant="outline" size="sm" icon-left="bell">Set up alerts</x-button>
            </x-admin::panel>

        @endif
        </div>

        @if($staff && ! $locked)
            {{-- Replaces the long list: only what this person CAN do, closed by default --}}
            <details class="profile-role rounded-2xl bg-white px-5 ring-1 ring-navy-100 sm:px-6 lg:col-span-2">
                <summary class="flex min-h-12 cursor-pointer items-center text-sm font-semibold text-navy-900">What your role can do</summary>
                <ul class="grid gap-2 pb-5 text-sm text-navy-800 sm:grid-cols-2" role="list">
                    @foreach(config('users.permissions') as $key => $label)
                        @if($user->can($key))
                            <li class="flex items-start gap-2"><x-icon name="check" class="mt-0.5 size-4 text-river-600" /> {{ $label }}</li>
                        @endif
                    @endforeach
                </ul>
            </details>
        @endif
    </div>
</x-admin::layout>
