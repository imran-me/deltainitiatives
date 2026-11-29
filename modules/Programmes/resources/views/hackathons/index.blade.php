{{-- /hackathons (spec §5, WP7). Open challenge banner · judging · past. Draft challenges never show; no invented events. --}}
@php
    $bn = app()->getLocale() === 'bn';
    $partnersUrl = \Illuminate\Support\Facades\Route::has('partners') ? route('partners') : url('/partners');
    $judgeUrl = \Illuminate\Support\Facades\Route::has('ideas.how-we-judge') ? route('ideas.how-we-judge') : url('/ideas/how-we-judge');
@endphp
<x-layouts.public
    :title="$bn ? 'হ্যাকাথন' : 'Hackathons'"
    :description="$bn ? 'প্রতিটি চ্যালেঞ্জ আসে একটি মন্ত্রণালয়, কোম্পানি বা এনজিও থেকে, যাদের একটি সমস্যা সমাধান দরকার।' : 'Every challenge comes from a ministry, company or NGO with a problem it wants solved. Winning means a pitch, not a trophy.'">

    <x-ui.page-hero
        :eyebrow="$bn ? 'হ্যাকাথন' : 'Hackathons'"
        :title="$bn ? 'বাস্তব সমস্যার মালিকসহ হ্যাকাথন' : 'Hackathons with a real problem owner'"
        :lead="$bn ? 'প্রতিটি চ্যালেঞ্জ আসে একটি মন্ত্রণালয়, কোম্পানি বা এনজিও থেকে, যাদের একটি সমস্যা সমাধান দরকার। জেতা মানে একটি পিচ, ট্রফি নয়।' : 'Every challenge comes from a ministry, company or NGO with a problem it wants solved. Winning means a pitch, not a trophy.'"
        :ctas="[
            ['label' => $bn ? 'আমরা কীভাবে বিচার করি' : 'How we judge', 'href' => $judgeUrl, 'variant' => 'secondary'],
        ]" />

    @forelse($open as $challenge)
        <x-ui.challenge-banner :programme="$challenge" />
    @empty
        @if($judging->isEmpty() && $past->isEmpty())
            <x-ui.section tone="mist" id="challenges">
                <x-ui.empty-state heading="h2"
                    :title="$bn ? 'আমাদের প্রথম চ্যালেঞ্জ তৈরি হচ্ছে।' : 'Our first challenge is being set up.'"
                    :body="$bn ? 'আপনার প্রতিষ্ঠানের কি এমন একটি সমস্যা আছে যা সমাধান করা দরকার?' : 'Want to bring a problem?'"
                    :cta="$bn ? 'একটি সমস্যা নিয়ে আসুন' : 'Bring a problem'"
                    :href="$partnersUrl" />
            </x-ui.section>
        @endif
    @endforelse

    @if($judging->isNotEmpty())
        <x-ui.section id="judging" :eyebrow="$bn ? 'বিচার চলছে' : 'Judging'" :title="$bn ? 'এখন বিচার চলছে' : 'Being judged now'">
            <ul class="grid gap-6 md:grid-cols-2" role="list">
                @foreach($judging as $challenge)
                    @include('programmes::hackathons.partials.card', ['challenge' => $challenge, 'heading' => 'h2'])
                @endforeach
            </ul>
        </x-ui.section>
    @endif

    @if($past->isNotEmpty())
        <x-ui.section tone="mist" id="past" :eyebrow="$bn ? 'আগের' : 'Past'" :title="$bn ? 'আগের চ্যালেঞ্জ' : 'Past challenges'"
            :lead="$bn ? 'প্রতিটি বিজয়ীর পরে কী হয়েছিল।' : 'What happened next for each winner.'">
            <ul class="grid gap-6 md:grid-cols-2" role="list">
                @foreach($past as $challenge)
                    @include('programmes::hackathons.partials.card', ['challenge' => $challenge, 'heading' => 'h2', 'showOutcome' => true])
                @endforeach
            </ul>
        </x-ui.section>
    @endif

    <x-ui.section :tone="$open->isEmpty() ? 'paper' : 'mist'" id="scoring" :eyebrow="$bn ? 'স্কোরিং' : 'Scoring'"
        :title="$bn ? 'রিয়েল-প্রবলেম টেস্টে বিচার' : 'Judged on the Real-Problem Test'"
        :lead="$bn ? 'পাঁচটি প্রশ্ন, প্রতিটি ২০ পয়েন্ট। চমক: ০ পয়েন্ট।' : 'Five questions, 20 points each. Wow factor: 0 points.'">
        <x-ui.wow-vs-works />
    </x-ui.section>
</x-layouts.public>
