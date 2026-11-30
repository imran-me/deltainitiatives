{{-- /talent. Grid renders only with >= Talent::MIN_PUBLIC verified, consented profiles. --}}
@php
    $bn = app()->getLocale() === 'bn';
    $hire = \Illuminate\Support\Facades\Route::has('hire') ? localized_route('hire') : url('/hire');
    $join = localized_route('talent.join');
    $base = localized_route('talent.index');
@endphp
<x-layouts.public
    :title="$bn ? 'ট্যালেন্ট' : 'Talent'"
    :description="$bn ? 'যাচাইকৃত শিক্ষার্থী ও গ্র্যাজুয়েট, ডেল্টার মাধ্যমে কোম্পানি হিসেবে নিয়োগ।' : 'Vetted students and graduates, hired through Delta as a company: one contract, managed delivery.'">
    <x-ui.page-hero
        :eyebrow="$bn ? 'ট্যালেন্ট' : 'Talent'"
        :title="$bn ? 'বাস্তব কাজ গড়ে তোলা ট্যালেন্ট' : 'Talent that builds real things.'"
        :lead="$bn ? 'যাচাইকৃত শিক্ষার্থী ও গ্র্যাজুয়েট, ডেল্টার মাধ্যমে কোম্পানি হিসেবে নিয়োগ: একটি চুক্তি, পরিচালিত ডেলিভারি।' : 'Vetted students and graduates, hired through Delta as a company: one contract, managed delivery.'"
        :ctas="[
            ['label' => $bn ? 'টিম চাই' : 'Request a team', 'href' => $hire],
            ['label' => $bn ? 'ট্যালেন্ট হিসেবে যোগ দিন' : 'Join as talent', 'href' => $join, 'variant' => 'secondary'],
        ]">
        <x-slot:aside>
            {{-- How hiring works: three plain steps, navy squares, the last one green (done). --}}
            <div class="mx-auto max-w-md">
                <p class="micro">{{ $bn ? 'নিয়োগ যেভাবে কাজ করে' : 'How hiring works' }}</p>
                <ol class="mt-4 space-y-4" role="list">
                    @foreach([
                        [$bn ? 'আমাদের বলুন কী দরকার।' : 'Tell us what you need.'],
                        [$bn ? 'আমরা একটি টিম ও নির্দিষ্ট কোটেশনসহ উত্তর দিই।' : 'We reply with a team and a fixed quote.'],
                        [$bn ? 'ডেল্টা ডেলিভারি পরিচালনা করে।' : 'Delta manages delivery.'],
                    ] as $i => [$step])
                        <li class="flex items-start gap-3">
                            <i aria-hidden="true" @class(['mt-1.5 block size-3 shrink-0', 'bg-[var(--px-on)]' => ! $loop->last, 'bg-[var(--px-done)]' => $loop->last])></i>
                            <span class="text-[var(--text)]"><span class="micro mr-2" lang="en">{{ sprintf('%02d', $i + 1) }}</span>{{ $step }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>
        </x-slot:aside>
    </x-ui.page-hero>

    <x-ui.section id="talent">
        @if(! $showGrid)
            <x-ui.empty-state heading="h2"
                :title="$bn ? 'আমাদের প্রথম যাচাইকৃত ট্যালেন্টদের যুক্ত করা হচ্ছে।' : 'Our first verified talents are being onboarded.'"
                :body="$bn ? 'এখনই একটি টিম দরকার? জানান, আমরা একটি নির্দিষ্ট কোটেশনসহ উত্তর দেব।' : 'Need a team now? Tell us what you need and we will reply with a fixed quote.'"
                :cta="$bn ? 'ট্যালেন্ট হিসেবে যোগ দিন' : 'Join as talent'" :href="$join"
                :secondary-cta="$bn ? 'টিম চাই' : 'Request a team'" :secondary-href="$hire" />
        @else
            @if($disciplines->count() > 1 || $skills->isNotEmpty())
                <nav aria-label="{{ $bn ? 'ট্যালেন্ট ফিল্টার' : 'Filter talent' }}" class="mb-8 flex flex-wrap items-center gap-2">
                    <a href="{{ $base }}#talent" class="chip {{ $discipline === '' && $skill === '' ? 'chip-green' : 'chip-ink' }}" @if($discipline === '' && $skill === '') aria-current="page" @endif>{{ $bn ? 'সবাই' : 'All' }}</a>
                    @foreach($disciplines as $d)
                        <a href="{{ $base }}?discipline={{ urlencode($d) }}#talent" class="chip {{ $discipline === $d ? 'chip-green' : 'chip-ink' }}" @if($discipline === $d) aria-current="page" @endif>{{ $d }}</a>
                    @endforeach
                    @foreach($skills as $s)
                        <a href="{{ $base }}?skill={{ urlencode($s) }}#talent" class="chip chip-mono {{ $skill === $s ? 'chip-green' : 'chip-ink' }}" @if($skill === $s) aria-current="page" @endif>{{ $s }}</a>
                    @endforeach
                </nav>
            @endif

            @if($talents->isEmpty())
                <x-ui.empty-state heading="h2"
                    :title="$bn ? 'এই ফিল্টারে কেউ নেই।' : 'No one matches this filter yet.'"
                    :cta="$bn ? 'সব ট্যালেন্ট দেখুন' : 'See all talent'" :href="$base" />
            @else
                <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach($talents as $talent)
                        <li><x-ui.talent-card :talent="$talent" heading="h2" /></li>
                    @endforeach
                </ul>
            @endif
        @endif
    </x-ui.section>

    {{-- Dashed = not yet proven: nothing here is invented (spec §10.5). Hidden until the owner sets real pay terms
         (config core.talent.show_pay_terms / DELTA_SHOW_PAY_TERMS); write the terms into the two rows when turning it on. --}}
    @if(config('core.talent.show_pay_terms'))
    <x-ui.section id="paid" :eyebrow="$bn ? 'ট্যালেন্টদের জন্য' : 'For talent'" :title="$bn ? 'আপনি কীভাবে আয় করবেন' : 'How you get paid'">
        <dl class="grid gap-4 border-2 border-dashed border-[var(--border)] p-6 sm:grid-cols-2">
            <div><dt class="micro">{{ $bn ? 'আয়ের ভাগ' : 'Revenue share' }}</dt><dd class="mt-1 text-[var(--muted)]">{{ $bn ? 'প্রকাশ করা হবে' : 'To be published' }}</dd></div>
            <div><dt class="micro">{{ $bn ? 'পেমেন্টের সময়' : 'Payment timing' }}</dt><dd class="mt-1 text-[var(--muted)]">{{ $bn ? 'প্রকাশ করা হবে' : 'To be published' }}</dd></div>
        </dl>
    </x-ui.section>
    @endif

    <x-ui.section tone="mist" align="center"
        :title="$bn ? 'ফ্রিল্যান্সার নয়, কোম্পানি হিসেবে নিয়োগ দিন' : 'Hire us as a company, not a freelancer'"
        :lead="$bn ? 'ডেল্টা চুক্তির পক্ষ। মান যাচাই ও ডেলিভারি আমাদের দায়িত্ব।' : 'Delta is the contract party. We check the quality and manage the delivery.'">
        <div class="flex flex-wrap justify-center gap-3">
            <x-ui.button :href="$hire">{{ $bn ? 'নির্দিষ্ট কোটেশন নিন' : 'Get a fixed quote' }}</x-ui.button>
            <x-ui.button :href="$join" variant="secondary">{{ $bn ? 'ট্যালেন্ট হিসেবে যোগ দিন' : 'Join as talent' }}</x-ui.button>
        </div>
    </x-ui.section>

    {{-- Coming next: not live, so dashed with hollow squares. --}}
    <x-ui.section>
        <div class="flex flex-wrap items-center gap-4 border-2 border-dashed border-[var(--border)] p-6">
            <span class="flex gap-1" aria-hidden="true">@for($i = 0; $i < 5; $i++)<i class="block size-3 shadow-[inset_0_0_0_1.5px_var(--px-off)]"></i>@endfor</span>
            <p class="font-semibold text-[var(--heading)]">{{ $bn ? 'আসছে: মাসিক ভিত্তিতে নির্দিষ্ট টিম নিয়োগ' : 'Coming next: hire a dedicated team monthly' }}</p>
        </div>
    </x-ui.section>
</x-layouts.public>
