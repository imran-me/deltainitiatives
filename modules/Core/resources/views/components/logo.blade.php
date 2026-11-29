{{-- Delta Initiatives lock-up: the final, locked logo. White version on dark backgrounds. --}}
@props(['compact' => false, 'dark' => true])
@if($compact)
    <x-delta-mark {{ $attributes->merge(['class' => 'h-9 w-auto']) }} />
@else
    <img src="{{ asset($dark ? 'images/brand/delta-initiatives-logo-white.svg' : 'images/brand/delta-initiatives-logo.svg') }}" alt="Delta Initiatives" width="134" height="52" {{ $attributes->merge(['class' => 'h-12 w-auto']) }}>
@endif
