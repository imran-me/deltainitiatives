{{--
    <x-ui.challenge-banner :programme="$programme" />
    Props: programme (Programmes Programme, spec §6: type=hackathon, slug, title, problem_en/bn, status announced|open,
           deadline/registration_deadline/ends_at, problemOwner (Partner, shown only when signed_at set)).
    Navy full bleed, "OPEN CHALLENGE" + red dot, problem as question, owner logo (signed only), deadline in mono, Register.
    Renders nothing unless status is announced or open. Never a fake date.
--}}
@props(['programme'])
@php
    $bn = app()->getLocale() === 'bn';
    $status = data_get($programme, 'status');
    $status = $status instanceof \BackedEnum ? $status->value : $status;
    $show = $programme && in_array($status, ['announced', 'open'], true);
    $problem = ($bn ? data_get($programme, 'problem_bn') : null) ?: data_get($programme, 'problem_en') ?: data_get($programme, 'title');
    $deadline = data_get($programme, 'registration_deadline') ?? data_get($programme, 'deadline') ?? data_get($programme, 'ends_at');
    $owner = data_get($programme, 'problemOwner') ?? data_get($programme, 'problem_owner');
    $ownerSigned = $owner && filled(data_get($owner, 'signed_at'));
    $ownerLogo = $ownerSigned ? data_get($owner, 'logo_url') ?? data_get($owner, 'logo') : null;
    if ($ownerLogo && ! \Illuminate\Support\Str::startsWith($ownerLogo, ['http', '/'])) {
        $ownerLogo = \Illuminate\Support\Facades\Storage::disk('public')->url($ownerLogo);
    }
    $slug = data_get($programme, 'slug');
    $href = $slug ? (\Illuminate\Support\Facades\Route::has('hackathons.show') ? route('hackathons.show', $slug) : url('/hackathons/'.$slug)) : null;
@endphp
@if($show)
<section {{ $attributes->merge(['class' => 'tone-navy section-pad']) }} aria-labelledby="challenge-{{ $slug }}">
    <div class="wrap grid gap-8 lg:grid-cols-[1fr_auto] lg:items-end">
        <div>
            <p class="micro inline-flex items-center gap-2">
                <span class="size-2 rounded-full bg-signal" aria-hidden="true"></span>
                {{ $status === 'open' ? ($bn ? 'চলমান চ্যালেঞ্জ' : 'Open challenge') : ($bn ? 'আসন্ন চ্যালেঞ্জ' : 'Announced challenge') }}
            </p>
            <h2 id="challenge-{{ $slug }}" class="mt-4 max-w-4xl text-h2">{{ $problem }}</h2>
            <div class="mt-6 flex flex-wrap items-center gap-x-6 gap-y-3">
                @if($deadline)
                    <p class="micro">{{ $bn ? 'নিবন্ধনের শেষ সময়' : 'Register by' }} <span lang="en" class="text-paper">{{ \Illuminate\Support\Carbon::parse($deadline)->format('j M Y') }}</span></p>
                @endif
                @if($ownerLogo)
                    <span class="logo-tile inline-flex"><img src="{{ $ownerLogo }}" alt="{{ data_get($owner, 'name') }}" height="32" class="h-8 w-auto" loading="lazy"></span>
                @elseif($ownerSigned)
                    <p class="micro">{{ $bn ? 'সমস্যার মালিক' : 'Problem owner' }}: <span class="text-paper">{{ data_get($owner, 'name') }}</span></p>
                @endif
            </div>
        </div>
        @if($href)
            <a href="{{ $href }}" class="btn btn-lg light">{{ $bn ? 'নিবন্ধন করুন' : 'Register' }} <span aria-hidden="true">→</span></a>
        @endif
    </div>
</section>
@endif
