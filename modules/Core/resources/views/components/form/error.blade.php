@props(['for', 'id' => null, 'bag' => 'default'])
@error($for, $bag)
    <p @if($id) id="{{ $id }}" @endif {{ $attributes->merge(['class' => 'mt-2 flex items-start gap-1.5 text-sm font-semibold text-[var(--heading)]']) }} role="alert">
        <x-icon name="circle-alert" class="mt-0.5 size-4 text-signal" />
        <span>{{ $message }}</span>
    </p>
@enderror
