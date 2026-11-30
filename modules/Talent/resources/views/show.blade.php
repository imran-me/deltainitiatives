{{-- /talent/{slug}. Only contact: "Hire via Delta". No email, phone or rates ever. --}}
@php
    $bn = app()->getLocale() === 'bn';
    $name = $talent->displayName();
    $bio = $talent->displayBio();
    $photo = $talent->photo;
    $photoUrl = $photo ? (\Illuminate\Support\Str::startsWith($photo, ['http', '/']) ? $photo : \Illuminate\Support\Facades\Storage::disk('public')->url($photo)) : null;
    $hire = (\Illuminate\Support\Facades\Route::has('hire') ? localized_route('hire') : url('/hire')).'?talent='.urlencode($talent->slug);
    $availLabels = $bn
        ? ['project' => 'প্রজেক্টের জন্য', 'monthly' => 'মাসিক', 'busy' => 'ব্যস্ত']
        : ['project' => 'Available for projects', 'monthly' => 'Available monthly', 'busy' => 'Busy now'];
    $ideaRoute = \Illuminate\Support\Facades\Route::has('public-ideas.show');
    $jsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'Person',
        'name' => $talent->name_en,
        'jobTitle' => $talent->discipline,
        'alumniOf' => $talent->university ? ['@type' => 'CollegeOrUniversity', 'name' => $talent->university] : null,
        'knowsAbout' => $talent->skills ?: null,
        'worksFor' => ['@type' => 'Organization', 'name' => setting('site_name')],
        'url' => url()->current(),
    ];
@endphp
<x-layouts.public :title="$name" :description="\Illuminate\Support\Str::limit((string) $bio ?: $name.' · '.$talent->discipline, 158)" :image="$photoUrl" og-type="profile" :json-ld="array_filter($jsonLd)"
    :alternates="['en' => route('talent.show', $talent->slug), 'bn' => route('bn.talent.show', $talent->slug)]">
    <x-ui.section>
        <div class="grid gap-10 md:grid-cols-[minmax(0,320px)_1fr] md:items-start">
            <div class="aspect-square overflow-hidden rounded-card bg-mist">
                @if($photoUrl)
                    <img src="{{ $photoUrl }}" alt="{{ $bn ? $name.'-এর ছবি' : 'Photo of '.$name }}" width="640" height="640" class="size-full object-cover">
                @endif
            </div>
            <div>
                <p class="font-mono text-xs uppercase tracking-wider text-[var(--muted)]">{{ $bn ? 'ডেল্টা ট্যালেন্ট' : 'Delta talent' }}</p>
                <h1 class="mt-3 text-h1">{{ $name }}</h1>
                <p class="mt-2 text-lg text-[var(--muted)]">
                    {{ collect([$talent->discipline, $talent->university])->filter()->implode(' · ') }}
                </p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <x-ui.chip tone="green" :mono="true">{{ $bn ? 'ডেল্টা যাচাইকৃত' : 'Verified by Delta' }}</x-ui.chip>
                    @isset($availLabels[$talent->availability])
                        <x-ui.chip>{{ $availLabels[$talent->availability] }}</x-ui.chip>
                    @endisset
                </div>
                @if($bio)
                    <p class="mt-6 max-w-prose">{{ \Illuminate\Support\Str::words($bio, 80) }}</p>
                @endif
                <div class="mt-8">
                    <x-ui.button :href="$hire" icon="arrow-right">{{ $bn ? 'ডেল্টার মাধ্যমে নিয়োগ দিন' : 'Hire via Delta' }}</x-ui.button>
                    <p class="mt-3 text-sm text-[var(--muted)]">{{ $bn ? 'ডেল্টা চুক্তির পক্ষ এবং ডেলিভারি পরিচালনা করে।' : 'Delta is the contract party and manages the delivery.' }}</p>
                </div>
            </div>
        </div>
    </x-ui.section>

    @if(! empty($talent->skills))
        <x-ui.section tone="mist" :eyebrow="$bn ? 'দক্ষতা' : 'Skills'" :title="$bn ? 'যা করেন' : 'What they do'">
            <ul class="flex flex-wrap gap-2">
                @foreach($talent->skills as $s)
                    <li><x-ui.chip :mono="true">{{ $s }}</x-ui.chip></li>
                @endforeach
            </ul>
        </x-ui.section>
    @endif

    @if(! empty($talent->portfolio))
        <x-ui.section :eyebrow="$bn ? 'পোর্টফোলিও' : 'Portfolio'" :title="$bn ? 'করা কাজ' : 'Work they have made'">
            <ul class="grid gap-4 sm:grid-cols-2">
                @foreach($talent->portfolio as $item)
                    <li class="card p-5">
                        <a href="{{ $item['url'] }}" rel="noopener nofollow" target="_blank" class="font-semibold underline underline-offset-4">{{ $item['title'] }}</a>
                        <p class="mt-1 truncate font-mono text-xs text-[var(--muted)]">{{ parse_url($item['url'], PHP_URL_HOST) }}</p>
                    </li>
                @endforeach
            </ul>
        </x-ui.section>
    @endif

    @if($ideas->isNotEmpty())
        <x-ui.section tone="mist" :eyebrow="$bn ? 'আইডিয়া' : 'Ideas'" :title="$bn ? 'যেসব আইডিয়ায় কৃতিত্ব আছে' : 'Ideas credited'">
            <ul class="space-y-3">
                @foreach($ideas as $idea)
                    <li class="card flex flex-wrap items-center gap-3 p-5">
                        <span class="font-mono text-xs text-[var(--muted)]">{{ $idea->public_code }}</span>
                        @if($ideaRoute)
                            <a href="{{ route('public-ideas.show', $idea->public_code) }}" class="font-semibold underline underline-offset-4">{{ $idea->title }}</a>
                        @else
                            <span class="font-semibold">{{ $idea->title }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-ui.section>
    @endif

    @if($delivered->isNotEmpty())
        <x-ui.section :eyebrow="$bn ? 'ডেলিভারি' : 'Delivered'" :title="$bn ? 'সম্পন্ন সেবা' : 'Services delivered'">
            <ul class="space-y-3">
                @foreach($delivered as $engagement)
                    <li class="card flex flex-wrap items-center justify-between gap-3 p-5">
                        <span class="font-semibold">{{ $engagement->title }}</span>
                        @if($engagement->end_date)
                            <span class="font-mono text-xs text-[var(--muted)]">{{ $engagement->end_date->format('M Y') }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-ui.section>
    @endif

    <x-ui.section tone="navy" align="center" :title="$bn ? 'এই ধরনের দক্ষতা দরকার?' : 'Need skills like these?'">
        <x-ui.button :href="$hire">{{ $bn ? 'ডেল্টার মাধ্যমে নিয়োগ দিন' : 'Hire via Delta' }}</x-ui.button>
    </x-ui.section>
</x-layouts.public>
