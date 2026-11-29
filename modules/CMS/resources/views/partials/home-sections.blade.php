{{--
    Home page, spec §1: exactly 8 sections, composed of x-ui.* components. Shared by home.blade.php (EN) and bn/home.blade.php (BN).
    Data from Modules\CMS\Support\HomeData. Sections self-hide when there is no real data. No counters.
    BN strings below are drafts: OWNER, native editor to approve before /bn goes live (spec §5).
--}}
@php
    $bn = app()->getLocale() === 'bn';
    $caseStudy = $caseStudy ?? null;
    $hackathon = $hackathon ?? null;
    $teamPhoto = $teamPhoto ?? null;
    $ideas = $ideas ?? collect();
    $services = $services ?? collect();
    $talents = $talents ?? collect();
    $outcomes = $outcomes ?? collect();
    $marketplaces = $marketplaces ?? [];
    $hasIdeas = $ideas->count() >= 3;
    $submitUrl = $bn && Route::has('bn.ideas.create') ? route('bn.ideas.create') : (Route::has('ideas.create') ? route('ideas.create') : url('/submit-an-idea'));
    $joinUrl = $bn ? url('/bn/talent/join') : url('/talent/join');
@endphp

{{-- 1. Hero --}}
<x-ui.page-hero
    :display="! $bn"
    eyebrow="DELTA INITIATIVES · DHAKA"
    :title="$bn ? 'চমক নয়, কাজের আইডিয়া।' : 'Not the wow idea. The one that works.'"
    :split="$bn ? null : 'The one that works.'"
    :lead="$bn
        ? 'আমরা সহজ, যুক্তিসঙ্গত আইডিয়া খুঁজি যা বাস্তব সমস্যার সমাধান করে, সেগুলো এমন মন্ত্রণালয় ও প্রতিষ্ঠানের কাছে নিয়ে যাই যারা তা বাস্তবায়ন করতে পারে, এবং এর পেছনের ট্যালেন্টদের কাজে ও আয়ে রাখি।'
        : 'We find simple, logical ideas that solve real problems, take them to the ministries and companies that can build them, and keep the talent behind them working and paid.'"
    :ctas="[
        ['label' => $bn ? 'আইডিয়া জমা দিন' : 'Submit an idea', 'href' => $submitUrl, 'variant' => 'primary'],
        ['label' => $bn ? 'ট্যালেন্ট নিন' : 'Hire our talent', 'href' => url('/hire'), 'variant' => 'secondary'],
    ]"
>
    <x-slot:aside>
        @if($hasIdeas)
            <div class="relative mx-auto grid max-w-md gap-4">
                @foreach($ideas as $idea)
                    <x-ui.idea-card :idea="$idea" :tilt="[0, -2, 2][$loop->index] ?? 0" heading="p" />
                @endforeach
            </div>
        @else
            <div class="mx-auto grid max-w-md gap-4">
                {{-- Real summit photo in full natural colour; the EON case card appears once, in the Proof section below. --}}
                <figure class="card overflow-hidden">
                    <img src="{{ asset('images/eon/eon-summit-booth.webp') }}" width="484" height="364" decoding="async" fetchpriority="high"
                         alt="{{ $bn ? 'বাংলাদেশ এআই বিজনেস সামিট ২০২৬-এ ডেল্টা ইনিশিয়েটিভসের ইওন বুথ' : 'The EON booth at the Bangladesh AI Business Summit 2026' }}" class="block h-auto w-full">
                    <figcaption class="micro p-4">{{ $bn ? 'বাংলাদেশ এআই বিজনেস সামিট ২০২৬, ঢাকা' : 'Bangladesh AI Business Summit 2026, Dhaka' }}</figcaption>
                </figure>
            </div>
        @endif
    </x-slot:aside>
    @unless($hasIdeas)
        <x-slot:below>
            @include('cms::partials.home-test-strip')
        </x-slot:below>
    @endunless
</x-ui.page-hero>

{{-- 2. Wow vs Works --}}
<x-ui.section tone="mist" id="wow-vs-works" :eyebrow="$bn ? 'আমাদের মাপকাঠি' : 'Our filter'">
    <x-ui.wow-vs-works :link="true" />
</x-ui.section>

{{-- 3. How it works: the one diagram --}}
<x-ui.section id="how" :eyebrow="$bn ? 'কীভাবে কাজ করে' : 'How it works'" :title="$bn ? 'জমা থেকে বাস্তবায়ন, পাঁচ ধাপে।' : 'From submitted to implemented, in five steps.'">
    <x-ui.stepper :strip="true" :legend="$bn ? 'প্রতিটি আইডিয়ায় এই একই পাঁচটি ঘর থাকে।' : 'The same five squares sit on every idea.'" :label="$bn ? 'কীভাবে কাজ করে' : 'How it works'" :steps="$bn ? [
        ['label' => 'জমা', 'caption' => 'সমস্যা আর কে টাকা দেবে, তা জানান।'],
        ['label' => 'যুক্তি যাচাই', 'caption' => 'পাঁচটি প্রশ্নে আমরা যাচাই করি।'],
        ['label' => 'প্রদর্শন', 'caption' => 'শক্ত আইডিয়া প্রকাশ পায়, আপনার নামে।'],
        ['label' => 'উপস্থাপন', 'caption' => 'মন্ত্রণালয়, প্রতিষ্ঠান ও ফোরামে নিয়ে যাই।'],
        ['label' => 'বাস্তবায়ন', 'caption' => 'কেউ তা গড়ে। কৃতিত্ব আপনার থাকে।'],
    ] : [
        ['label' => 'Submit', 'caption' => 'Tell us the problem and who pays.'],
        ['label' => 'Logic review', 'caption' => 'We test it against five questions.'],
        ['label' => 'Showcase', 'caption' => 'Strong ideas go public, credited to you.'],
        ['label' => 'Pitched', 'caption' => 'We take it to ministries, companies, forums.'],
        ['label' => 'Implemented', 'caption' => 'Someone builds it. You stay credited.'],
    ]" />
</x-ui.section>

{{-- 4. Featured ideas (or 4b when fewer than 3 published) --}}
@if($hasIdeas)
    <x-ui.section id="ideas" :eyebrow="$bn ? 'আইডিয়া' : 'Ideas'" :title="$bn ? 'যে আইডিয়ার ক্রেতা আছে, শুধু মঞ্চ নয়।' : 'Ideas with a buyer, not just a stage.'">
        <x-slot:actions>
            <a href="{{ url('/ideas') }}" class="link inline-flex min-h-11 items-center">{{ $bn ? 'সব আইডিয়া' : 'All ideas' }} <span aria-hidden="true" class="ml-1">→</span></a>
        </x-slot:actions>
        <div class="grid gap-6 md:grid-cols-3">
            @foreach($ideas as $idea)
                <x-ui.idea-card :idea="$idea" />
            @endforeach
        </div>
    </x-ui.section>
@else
    <x-ui.section id="ideas" :eyebrow="$bn ? 'আইডিয়া' : 'Ideas'">
        <x-ui.empty-state
            :title="$bn ? 'প্রথম আইডিয়াগুলো যাচাই চলছে।' : 'The first ideas are being screened.'"
            :body="$bn ? 'আপনারটিও তার একটি হতে পারে।' : 'Yours could be one of them.'"
            :cta="$bn ? 'আইডিয়া জমা দিন' : 'Submit an idea'"
            :href="$submitUrl" />
    </x-ui.section>
@endif

{{-- 5. Next hackathon: only an announced/open hackathon; the banner itself also self-hides --}}
@if($hackathon)
    <x-ui.challenge-banner :programme="$hackathon" />
@endif

{{-- 6. Talent + Delta Build --}}
<x-ui.section id="build" :eyebrow="$bn ? 'ডেল্টা বিল্ড' : 'Delta Build'"
    :title="$bn ? 'আইডিয়ার পেছনের মানুষেরাই আপনার জন্য গড়ে।' : 'The people behind the ideas build for you.'"
    :lead="$bn ? 'ফ্রিল্যান্সার নয়, একটি প্রতিষ্ঠান হিসেবে আমাদের নিন। যাচাই করা শিক্ষার্থী ট্যালেন্ট, ডেল্টার ব্যবস্থাপনা ও মান-যাচাইসহ।' : 'Hire us as a company, not a freelancer. Vetted student talent, managed and quality-checked by Delta.'">
    <div @class(['grid gap-8', 'lg:grid-cols-[1fr_1.4fr] lg:items-center' => $teamPhoto])>
        @if($teamPhoto)
            <x-ui.delta-window :img="asset($teamPhoto)" :alt="$bn ? 'ডেল্টা টিম' : 'The Delta Initiatives team'" />
        @endif
        @if($services->isNotEmpty())
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($services as $service)
                    <x-ui.service-tile :service="$service" />
                @endforeach
            </div>
        @endif
    </div>

    @if($marketplaces)
        <p class="micro mt-8" lang="en">ALSO ON {{ strtoupper(implode(' · ', array_keys($marketplaces))) }}, AS A COMPANY</p>
    @endif

    @if($talents->count() >= 4)
        <ul class="mt-10 flex snap-x gap-4 overflow-x-auto pb-4" tabindex="0" aria-label="{{ $bn ? 'যাচাই করা ট্যালেন্ট' : 'Verified talent' }}">
            @foreach($talents as $talent)
                <li class="w-64 shrink-0 snap-start"><x-ui.talent-card :talent="$talent" /></li>
            @endforeach
        </ul>
    @endif

    <div class="btns mt-10">
        <x-ui.button :href="url('/hire')" variant="primary">{{ $bn ? 'নির্দিষ্ট মূল্যের প্রস্তাব নিন' : 'Get a fixed quote' }}</x-ui.button>
        <x-ui.button :href="$joinUrl" variant="secondary">{{ $bn ? 'ট্যালেন্ট হিসেবে যোগ দিন' : 'Join as talent' }}</x-ui.button>
    </div>
</x-ui.section>

{{-- 7. Proof: EON case + ProofBand (self-hides under 3 real outcomes) --}}
@if($caseStudy || $outcomes->count() >= 3)
    <x-ui.section tone="mist" id="proof" :eyebrow="$bn ? 'প্রমাণ' : 'Proof'">
        @if($caseStudy)
            <x-ui.case-card :case="$caseStudy" :number="1" :wide="true" />
        @endif
        <x-ui.proof-band :outcomes="$outcomes" class="mt-8" />
    </x-ui.section>
@endif

{{-- 8. Trust band (the only Idea Ledger mention) + split CTA --}}
<x-ui.trust-band />
<x-ui.section id="start" :eyebrow="$bn ? 'শুরু করুন' : 'Start here'">
    <x-ui.split-cta />
</x-ui.section>
