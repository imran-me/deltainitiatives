{{-- /about (spec §5, WP7). Story · The name · How we work · Team (real, published rows only) · Idea ownership. --}}
@php
    $bn = app()->getLocale() === 'bn';
    $url = fn (string $name, string $path, array $params = []) => \Illuminate\Support\Facades\Route::has($name) ? route($name, $params) : url($path);
    $people = collect($team ?? [])->reject(fn ($m) => (bool) $m->is_demo)->values();
    $advisorsReal = collect($advisors ?? [])->reject(fn ($m) => (bool) $m->is_demo)->values();
    $arms = [
        ['Ideas', 'আইডিয়া', 'We collect simple, logical ideas that solve a real problem, test them, and credit the person who had them.', 'যে সহজ, যুক্তিসঙ্গত আইডিয়া বাস্তব সমস্যার সমাধান করে, আমরা সেগুলো সংগ্রহ করি, যাচাই করি এবং যার আইডিয়া তাঁকে কৃতিত্ব দিই।', $url('public-ideas.index', '/ideas')],
        ['Build', 'বিল্ড', 'Delta Build: vetted student teams, managed by Delta, delivering software, systems, brands and research.', 'ডেল্টা বিল্ড: যাচাই করা শিক্ষার্থী দল, ডেল্টার ব্যবস্থাপনায়, সফটওয়্যার, সিস্টেম, ব্র্যান্ড ও গবেষণা সেবা দেয়।', $url('services.index', '/services')],
        ['Insights', 'ইনসাইটস', 'Short, plain write-ups on the problems we see and what we learned trying to solve them.', 'আমরা যে সমস্যাগুলো দেখি এবং সমাধান করতে গিয়ে যা শিখি, তা নিয়ে সহজ ভাষায় ছোট লেখা।', $url('insights.index', '/insights')],
        ['Hackathons', 'হ্যাকাথন', 'Challenges set by a real problem owner. Winning means a pitch to the people who can implement it.', 'বাস্তব সমস্যার মালিকের দেওয়া চ্যালেঞ্জ। জেতা মানে যারা বাস্তবায়ন করতে পারেন তাঁদের সামনে পিচ।', $url('hackathons.index', '/hackathons')],
    ];
@endphp
<x-layouts.public
    :title="$bn ? 'আমাদের কথা' : 'About'"
    :description="$bn ? 'ডেল্টা ইনিশিয়েটিভস বাস্তব সমস্যার সহজ, যুক্তিসঙ্গত আইডিয়া খুঁজে বের করে, যারা বাস্তবায়ন করতে পারেন তাঁদের কাছে নিয়ে যায়, এবং এর পেছনের মেধাবীদের কাজে ও আয়ে রাখে।' : 'Delta Initiatives finds the simple, logical ideas that solve real problems, takes them to the people who can implement them, and keeps the talent behind them working and paid.'">

    <x-ui.page-hero
        :eyebrow="$bn ? 'আমাদের কথা' : 'About'"
        :title="$bn ? 'চমক নয়, কাজের আইডিয়া' : 'Not the wow idea. The one that works'"
        :lead="$bn ? 'ডেল্টা ইনিশিয়েটিভস বাস্তব সমস্যার সহজ, যুক্তিসঙ্গত আইডিয়া খুঁজে বের করে, যারা বাস্তবায়ন করতে পারেন তাঁদের কাছে নিয়ে যায়, এবং এর পেছনের মেধাবীদের কাজে ও আয়ে রাখে।' : 'Delta Initiatives finds the simple, logical ideas that solve real problems, takes them to the people who can implement them, and keeps the talent behind them working and paid.'"
        :ctas="[
            ['label' => $bn ? 'আইডিয়া জমা দিন' : 'Submit an idea', 'href' => $url('ideas.create', '/submit-an-idea')],
            ['label' => $bn ? 'ট্যালেন্ট নিন' : 'Hire talent', 'href' => $url('hire', '/hire'), 'variant' => 'secondary'],
        ]" />

    {{-- Story: the founder's anti-wow thesis (The Core Idea, 29 Nov 2026) --}}
    <x-ui.section id="story" number="01" :eyebrow="$bn ? 'গল্প' : 'Story'" :title="$bn ? 'চমকের সমস্যা' : 'The problem with wow'">
        <div class="grid gap-10 lg:grid-cols-2">
            <div class="measure space-y-5">
                <p>{{ $bn ? 'অনেক বিশ্ববিদ্যালয় শিক্ষার্থী একটি আইডিয়া নিয়ে আসেন, প্রোটোটাইপ বানান, একটি প্রতিযোগিতা জেতেন, আর সেখানেই শেষ। আইডিয়াটির কোনো বাজারমূল্য নেই। আছে শুধু চমক।' : 'Many university students come up with an idea, build a prototype, win a contest, and that is the end of it. The idea has no market value. It only has a surprising "wow" factor.' }}</p>
                <p>{{ $bn ? 'আমরা অন্য ধরনের আইডিয়া চাই: যা চমকপ্রদ নয়, কিন্তু একটি বাস্তব সমস্যার সমাধান করে। যার যুক্তি শক্ত, বাজার বাস্তব, এবং কারও জন্য মূল্য আছে: একটি কোম্পানি, ব্যবসা, সুশাসন, জলবায়ু বা এসডিজি।' : 'We look for a different kind of idea: not wow, but one that solves a real problem. It has strong logic, a real market, and value for someone: a company, a business, good governance, climate or the SDGs.' }}</p>
                <p>{{ $bn ? 'এরপর আমরা সেই আইডিয়া মন্ত্রণালয়, কোম্পানি ও ফোরামের কাছে নিয়ে যাই, যারা এটি বাস্তবায়ন করতে পারে।' : 'Then we take those ideas to the ministries, companies and forums that can implement them.' }}</p>
            </div>
            <x-ui.wow-vs-works />
        </div>
    </x-ui.section>

    {{-- The name --}}
    <x-ui.section tone="mist" id="name" number="02" :eyebrow="$bn ? 'নাম' : 'The name'" :title="$bn ? 'Δ মানে পরিবর্তন' : 'Δ means change'">
        <div class="grid gap-6 md:grid-cols-2">
            <div class="card p-6 md:p-8">
                <p class="micro">Δ</p>
                <p class="mt-3">{{ $bn ? 'গণিত ও বিজ্ঞানে ডেল্টা (Δ) মানে পরিবর্তন: আগে আর পরের পার্থক্য। আমরা সেই পার্থক্যটুকু মাপি, তালির শব্দ নয়।' : 'In maths and science, delta (Δ) is the symbol for change: the difference between before and after. That difference is what we count, not the applause.' }}</p>
            </div>
            <div class="card p-6 md:p-8">
                <p class="micro">{{ $bn ? 'ব-দ্বীপ' : 'The delta' }}</p>
                <p class="mt-3">{{ $bn ? 'বাংলাদেশ পৃথিবীর সবচেয়ে বড় ব-দ্বীপের ওপর দাঁড়িয়ে। আমরা যে সমস্যাগুলো নিয়ে কাজ করি, সেগুলো এই মাটির, এই মানুষের।' : 'Bangladesh sits on the largest river delta in the world. The problems we work on belong to this land and the people who live on it.' }}</p>
            </div>
        </div>
    </x-ui.section>

    {{-- How we work: four arms --}}
    <x-ui.section id="how-we-work" number="03" :eyebrow="$bn ? 'কীভাবে কাজ করি' : 'How we work'" :title="$bn ? 'চারটি শাখা, একটি লক্ষ্য' : 'Four arms, one aim'">
        <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4" role="list">
            @foreach($arms as [$en, $bnName, $enBody, $bnBody, $href])
                <li class="card flex flex-col p-6">
                    <p class="micro" lang="en">{{ sprintf('%02d', $loop->iteration) }}</p>
                    <h3 class="mt-3 text-h3">{{ $bn ? $bnName : $en }}</h3>
                    <p class="mt-3 flex-1 text-[var(--muted)]">{{ $bn ? $bnBody : $enBody }}</p>
                    <a class="link mt-5 text-small" href="{{ $href }}">{{ $bn ? 'আরও দেখুন' : 'See more' }} <span aria-hidden="true">→</span></a>
                </li>
            @endforeach
        </ul>
    </x-ui.section>

    {{-- Team: only real, published people with their consent (no demo rows, no "to be announced" cards) --}}
    <x-ui.section tone="mist" id="team" number="04" :eyebrow="$bn ? 'দল' : 'Team'" :title="$bn ? 'যাঁরা ডেল্টা চালান' : 'The people behind Delta'">
        @php
            $members = $people->isNotEmpty() ? $people : collect([(object) [
                'name' => 'Md Imran Hossain', 'name_bn' => null, 'role' => 'Founder', 'role_bn' => 'প্রতিষ্ঠাতা',
                'photo' => asset('images/people/md-imran-hossain.webp'), 'linkedin_url' => 'https://www.linkedin.com/in/msgimran/',
            ]]);
        @endphp
        <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3" role="list">
            @foreach($members as $member)
                @php
                    $photo = $member->photo ?? (method_exists($member, 'photoUrl') ? $member->photoUrl() : null);
                    $name = ($bn ? ($member->name_bn ?? null) : null) ?: $member->name;
                    $role = ($bn ? ($member->role_bn ?? null) : null) ?: $member->role;
                @endphp
                <li class="card overflow-hidden">
                    @if($photo)
                        <img src="{{ $photo }}" alt="{{ $name }}" width="600" height="600" class="aspect-square w-full object-cover" loading="lazy" decoding="async">
                    @endif
                    <div class="p-6">
                        <h3 class="text-h3">{{ $name }}</h3>
                        @if($role)<p class="mt-1 text-[var(--muted)]">{{ $role }}</p>@endif
                        @if(filled($member->linkedin_url ?? null))
                            <a class="link mt-3 inline-block text-small" href="{{ $member->linkedin_url }}" target="_blank" rel="noopener noreferrer">LinkedIn</a>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
        {{-- OWNER: add team members (with photo consent) in Admin → Team. Demo rows are never shown here. --}}

        @if($advisorsReal->isNotEmpty())
            <h3 class="mt-14 text-h3">{{ $bn ? 'উপদেষ্টা' : 'Advisors' }}</h3>
            <ul class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3" role="list">
                @foreach($advisorsReal as $member)
                    <li class="card p-6">
                        <p class="font-semibold">{{ ($bn ? $member->name_bn : null) ?: $member->name }}</p>
                        @if($member->role)<p class="mt-1 text-small text-[var(--muted)]">{{ ($bn ? $member->role_bn : null) ?: $member->role }}</p>@endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.section>

    {{-- Idea ownership --}}
    <x-ui.section id="idea-ownership" number="05" :eyebrow="$bn ? 'আইডিয়ার মালিকানা' : 'Idea ownership'" :title="$bn ? 'যার আইডিয়া, কৃতিত্ব তাঁর' : 'The credit stays with the person who had the idea'"
        :lead="$bn ? 'প্রতিটি জমা দেওয়া আইডিয়া একটি তারিখযুক্ত রসিদ ও আইডি পায়। এটি লেখকত্বের একটি রেকর্ড; আমাদের কাজের একটি অংশ, পুরোটা নয়।' : 'Every submitted idea gets a dated receipt with an ID. It is a record of authorship: one part of what we do, not the whole.'">
        <div class="btns">
            <x-ui.button :href="$url('about.idea-ownership', '/about/idea-ownership')" variant="secondary">{{ $bn ? 'কীভাবে কাজ করে' : 'How it works' }}</x-ui.button>
            <x-ui.button :href="$url('verify', '/verify')" variant="text">{{ $bn ? 'রসিদ যাচাই করুন' : 'Verify a receipt' }} →</x-ui.button>
        </div>
    </x-ui.section>
</x-layouts.public>
