{{-- Accessible summary shown at the top of a form after a failed submit. --}}
@if($errors->any())
    <div {{ $attributes->merge(['class' => 'rounded-card border border-[var(--border)] border-l-[3px] border-l-signal bg-[var(--surface)] p-4']) }} role="alert" tabindex="-1" id="form-errors">
        <div class="flex items-start gap-3">
            <x-icon name="circle-alert" class="mt-0.5 size-5 text-signal" />
            <div>
                <p class="text-sm font-bold text-[var(--heading)]">{{ trans_choice('core::ui.forms.errors_title', $errors->count(), ['count' => $errors->count()]) }}</p>
                <ul class="mt-2 list-disc space-y-1 pl-4 text-sm text-[var(--text)]">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
@endif
