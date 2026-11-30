{{--
    Site footer (Website Build Spec §5): Impact and Insights live here + About.
    Optional newsletter band. No counters, no "Sample" notes. Legacy routes fall back to paths until WP7 redirects land.
--}}
@php
    $bn = app()->getLocale() === 'bn';
    $link = function (array $names, string $path) {
        foreach ($names as $name) {
            if (\Illuminate\Support\Facades\Route::has($name)) {
                return route($name);
            }
        }
        return url($path);
    };
    $socials = array_filter([
        'LinkedIn' => setting('social_linkedin'),
        'Facebook' => setting('social_facebook'),
        'X' => setting('social_x'),
        'YouTube' => setting('social_youtube'),
        'Instagram' => setting('social_instagram'),
    ]);
    $columns = [
        $bn ? 'আইডিয়া' : 'Ideas' => [
            [$bn ? 'সব আইডিয়া' : 'All ideas', $link(['public-ideas.index'], '/ideas')],
            [$bn ? 'আমরা কীভাবে যাচাই করি' : 'How we judge', $link(['ideas.how-we-judge', 'public-ideas.how-we-judge'], '/ideas/how-we-judge')],
            [$bn ? 'আইডিয়া জমা দিন' : 'Submit an idea', $link(['ideas.create'], '/submit-an-idea')],
            [$bn ? 'রসিদ যাচাই করুন' : 'Verify a receipt', $link(['ideas.verify'], '/verify')],
            [$bn ? 'হ্যাকাথন' : 'Hackathons', $link(['hackathons.index'], '/hackathons')],
        ],
        $bn ? 'ট্যালেন্ট ও সেবা' : 'Talent & Build' => [
            [$bn ? 'ট্যালেন্ট' : 'Talent', $link(['talent.index'], '/talent')],
            [$bn ? 'ট্যালেন্ট হিসেবে যোগ দিন' : 'Join as talent', $link(['talent.join'], '/talent/join')],
            [$bn ? 'সেবা' : 'Services', $link(['services.index'], '/services')],
            [$bn ? 'ট্যালেন্ট নিন' : 'Hire talent', $link(['hire', 'hire.create'], '/hire')],
        ],
        $bn ? 'প্রতিষ্ঠান' : 'Delta' => [
            [$bn ? 'আমাদের কথা' : 'About', $link(['about'], '/about')],
            [$bn ? 'প্রভাব' : 'Impact', $link(['impact'], '/impact')],
            [$bn ? 'ফিড' : 'Feed', $bn ? $link(['bn.feed.index'], '/bn/feed') : $link(['feed.index'], '/feed')],
            [$bn ? 'ইনসাইটস' : 'Insights', $link(['insights.index'], '/insights')],
            [$bn ? 'অংশীদার' : 'Partners', $link(['partners'], '/partners')],
            [$bn ? 'যোগাযোগ' : 'Contact', $link(['contact.create'], '/contact')],
        ],
    ];
    $logoSrc = filled(setting('logo_path')) ? \Illuminate\Support\Facades\Storage::disk('public')->url(setting('logo_path')) : asset('images/brand/delta-initiatives-logo.svg');
@endphp
@if($newsletter ?? true)
    <section class="tone-mist border-t border-[var(--border)]" aria-labelledby="dispatch-title">
        <div class="wrap grid gap-8 py-16 md:grid-cols-2 md:items-end md:py-20">
            <div>
                <p class="micro">{{ __('core::ui.footer.newsletter_title') }}</p>
                <h2 id="dispatch-title" class="mt-3 text-h3">{{ $bn ? 'মাসে একটি ইমেইল। কাজের খবর, কোলাহল নয়।' : 'One email a month. What moved, not noise.' }}</h2>
                <p class="mt-3 text-[var(--muted)]">{{ __('core::ui.footer.newsletter_text') }}</p>
            </div>
            <div><x-newsletter::signup variant="light" source="footer" /></div>
        </div>
    </section>
@endif
<footer class="border-t border-[var(--border)] bg-[var(--bg)]">
    <div class="wrap grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1fr]">
        <div class="max-w-sm">
            <a href="{{ $bn ? route('bn.home') : route('home') }}" class="inline-block">
                <img src="{{ $logoSrc }}" width="134" height="52" alt="Delta Initiatives" class="header-logo h-11 w-auto" loading="lazy" decoding="async">
            </a>
            <p class="mt-5 text-small text-[var(--muted)]">
                @if($bn)
                    {{-- [needs editor] --}}চমক নয়, কাজের আইডিয়া। আমরা বাস্তব সমস্যার সহজ, যৌক্তিক সমাধান খুঁজি, যারা বাস্তবায়ন করতে পারে তাদের কাছে নিয়ে যাই, আর পেছনের ট্যালেন্টদের কাজে ও আয়ে রাখি।
                @else
                    Not the wow idea. The one that works. We find simple, logical ideas that solve real problems, take them to the people who can build them, and keep the talent behind them working and paid.
                @endif
            </p>
            @if(filled(setting('contact_email')))
                <p class="mt-2 text-small"><a class="link inline-flex min-h-11 items-center" href="mailto:{{ setting('contact_email') }}">{{ setting('contact_email') }}</a></p>
            @endif
            @if($socials)
                <ul class="mt-1 flex flex-wrap gap-x-4 text-small">
                    @foreach($socials as $label => $url)
                        <li><a href="{{ $url }}" class="link inline-flex min-h-11 items-center" target="_blank" rel="noopener noreferrer" lang="en">{{ $label }}</a></li>
                    @endforeach
                </ul>
            @endif
        </div>
        @foreach($columns as $heading => $items)
            <div>
                <h2 class="micro">{{ $heading }}</h2>
                <ul class="mt-4 space-y-1">
                    @foreach($items as [$label, $href])
                        <li><a href="{{ $href }}" class="inline-flex min-h-11 items-center text-small font-semibold text-[var(--heading)] hover:underline hover:underline-offset-4">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </div>
    <div class="wrap flex flex-col gap-3 border-t border-[var(--border)] py-6 text-small text-[var(--muted)] md:flex-row md:items-center md:justify-between">
        <p>© <span lang="en">{{ now()->year }}</span> {{ setting('site_name', 'Delta Initiatives') }}. {{ $bn ? 'চুক্তি স্বাক্ষরের পরেই আমরা কোনো অংশীদারের নাম প্রকাশ করি।' : 'We list a partner only after an agreement is signed.' }}</p>
        <ul class="flex flex-wrap gap-x-4">
            <li><a class="inline-flex min-h-11 items-center hover:underline" href="{{ route('legal.show', 'privacy') }}">{{ __('core::ui.footer.privacy') }}</a></li>
            <li><a class="inline-flex min-h-11 items-center hover:underline" href="{{ route('legal.show', 'terms') }}">{{ __('core::ui.footer.terms') }}</a></li>
            <li><a class="inline-flex min-h-11 items-center hover:underline" href="{{ route('legal.show', 'contributor-agreement') }}">{{ __('core::ui.footer.agreement') }}</a></li>
        </ul>
    </div>
</footer>
