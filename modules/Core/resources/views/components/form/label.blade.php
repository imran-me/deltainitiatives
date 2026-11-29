@props(['for' => null, 'required' => false, 'optional' => true])
<label @if($for) for="{{ $for }}" @endif {{ $attributes->merge(['class' => 'flex items-baseline justify-between gap-3 field-label']) }}>
    <span>{{ $slot }}@if($required)<span class="text-[var(--heading)]" aria-hidden="true"> *</span>@endif</span>
    @if(! $required && $optional)
        <span class="text-xs font-normal field-hint">{{ __('core::ui.forms.optional') }}</span>
    @endif
</label>
