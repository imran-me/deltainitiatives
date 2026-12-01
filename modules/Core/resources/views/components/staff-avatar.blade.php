{{-- One avatar for every staff screen. Initials sit under the photo, so a missing photo falls back without JavaScript.
     Name printed beside it:  <x-staff-avatar :user="$u" size="md" />
     Avatar on its own:       <x-staff-avatar :user="$u" size="sm" label />
     Online dot:              add presence
     Public photo:            add public  (ONLY in the public profile preview) --}}
@props(['user' => null, 'name' => null, 'size' => 'md', 'label' => false, 'presence' => false, 'public' => false, 'eager' => false])
@php
    $who = $name ?: ($user?->name ?: 'Former colleague');
    // Staff photos are served to staff only, so don't ask for one the viewer can't open.
    $src = $public ? $user?->publicPhotoUrl() : (auth()->user()?->hasPermission('dashboard.view') ? $user?->photoUrl() : null);
    $online = $presence && $user?->isOnline();
@endphp
<span {{ $attributes->merge(['class' => 'staff-av']) }} data-size="{{ $size }}" data-tone="{{ ($user?->id ?? 0) % 6 }}">
    <span aria-hidden="true">{{ initials($who) }}</span>
    @if($src)<img src="{{ $src }}" alt="" width="96" height="96" loading="{{ $eager ? 'eager' : 'lazy' }}" decoding="async">@endif
    @if($online)<i class="staff-av-dot" aria-hidden="true"></i>@endif
    @if($label || $online)<span class="sr-only">{{ $label ? $who.($online ? ', online now' : '') : 'Online now' }}</span>@endif
</span>
