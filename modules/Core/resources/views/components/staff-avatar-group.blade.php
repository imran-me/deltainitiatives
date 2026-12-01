{{-- <x-staff-avatar-group :users="$space->members" label="Members" />
     Shows 4 people, then "+N". Screen readers hear one sentence, not a list of initials. --}}
@props(['users', 'size' => 'sm', 'max' => 4, 'label' => 'People'])
@php
    $all = collect($users)->values();
    $shown = $all->take($max);
    $more = $all->count() - $shown->count();
@endphp
@if($all->isNotEmpty())
    <span {{ $attributes->merge(['class' => 'staff-av-group']) }} role="img" aria-label="{{ $label }}: {{ $shown->pluck('name')->implode(', ') }}{{ $more ? ' and '.$more.' more' : '' }}">
        @foreach($shown as $person)<x-staff-avatar :user="$person" :size="$size" />@endforeach
        @if($more)<span class="staff-av staff-av-more" data-size="{{ $size }}">+{{ $more }}</span>@endif
    </span>
@endif
