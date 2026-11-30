{{--
    Site header (Website Build Spec §5).
    EN: Ideas · Hackathons · Talent · Services · About + [Hire talent] (text) + [Submit an idea] (green).
    BN: আইডিয়া · হ্যাকাথন · ট্যালেন্ট · সেবা · আমাদের কথা + [ট্যালেন্ট নিন] [আইডিয়া জমা দিন]  [needs editor]
    Routes that other work packages add (hackathons.index, talent.index, hire) fall back to their path until registered.
    Logo is locked: static, never animated or recoloured.
--}}
@php
    $bn = app()->getLocale() === 'bn';
    $link = function (array $names, string $path) use ($bn) {
        foreach ($names as $name) {
            if ($bn && \Illuminate\Support\Facades\Route::has('bn.'.$name)) {
                return route('bn.'.$name);
            }
        }
        foreach ($names as $name) {
            if (\Illuminate\Support\Facades\Route::has($name)) {
                return route($name);
            }
        }
        return url($path);
    };
    $isActive = fn (string $patterns) => collect(explode('|', $patterns))->contains(fn ($p) => request()->routeIs($p));
    $nav = [
        [$link(['public-ideas.index'], '/ideas'), $bn ? 'আইডিয়া' : 'Ideas', 'public-ideas.*|ideas.how*|bn.ideas.list'],
        [$link(['hackathons.index', 'programmes.index'], '/hackathons'), $bn ? 'হ্যাকাথন' : 'Hackathons', 'hackathons.*|programmes.*|bn.hackathons.*'],
        [$link(['talent.index'], '/talent'), $bn ? 'ট্যালেন্ট' : 'Talent', 'talent.index|talent.show|bn.talent.index'],
        [$link(['services.index'], '/services'), $bn ? 'সেবা' : 'Services', 'services.*|bn.services.*'],
        [$bn ? $link(['bn.feed.index'], '/bn/feed') : $link(['feed.index'], '/feed'), $bn ? 'ফিড' : 'Feed', 'feed.*|bn.feed.*'],
        [$link(['about'], '/about'), $bn ? 'আমাদের কথা' : 'About', 'about|about.*|bn.about'],
        [$link(['team.index'], '/our-team'), $bn ? 'আমাদের টিম' : 'Our Team', 'team.*|bn.team.*'],
    ];
    $hireUrl = $link(['hire', 'hire.create'], '/hire');
    $submitUrl = $link(['ideas.create'], '/submit-an-idea');
    $alts = $alternates ?? [];
    $logoSrc = filled(setting('logo_path')) ? \Illuminate\Support\Facades\Storage::disk('public')->url(setting('logo_path')) : asset('images/brand/delta-initiatives-logo.svg');
@endphp
<header class="site-header" data-site-header @if($solid ?? false) data-solid @endif>
    <div class="wrap flex h-18 items-center justify-between gap-4">
        <a href="{{ $bn ? route('bn.home') : route('home') }}" class="shrink-0" aria-label="{{ setting('site_name', 'Delta Initiatives') }}, {{ $bn ? 'হোম' : 'home' }}">
            <img src="{{ $logoSrc }}" width="134" height="52" alt="Delta Initiatives" class="header-logo h-11 w-auto" decoding="async" fetchpriority="high">
        </a>

        <nav class="hidden items-center gap-1 xl:flex" aria-label="{{ $bn ? 'প্রধান' : 'Main' }}">
            @foreach($nav as [$href, $label, $patterns])
                <a href="{{ $href }}" class="nav-link" @if($isActive($patterns)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        <div class="flex items-center gap-2">
            @if(count($alts) > 1)
                <div class="hidden items-center sm:flex" role="group" aria-label="{{ __('core::ui.language.label') }}">
                    @foreach($alts as $code => $href)
                        @continue(app()->getLocale() === $code)
                        <a href="{{ $href }}" hreflang="{{ $code }}" lang="{{ $code }}" class="nav-link">{{ __('core::ui.language.'.$code) }}</a>
                    @endforeach
                </div>
            @endif
            <button type="button" class="nav-link min-w-11 justify-center px-2.5" data-theme-toggle aria-pressed="false" aria-label="{{ $bn ? 'ডার্ক মোড' : 'Dark mode' }}">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5Z"/></svg>
            </button>
            <a href="{{ $hireUrl }}" class="btn btn-text btn-sm hidden xl:inline-flex">{{ $bn ? 'ট্যালেন্ট নিন' : 'Hire talent' }}</a>
            <a href="{{ $submitUrl }}" class="btn btn-primary btn-sm hidden sm:inline-flex">{{ $bn ? 'আইডিয়া জমা দিন' : 'Submit an idea' }}</a>
            <button type="button" class="nav-link px-2.5 xl:hidden" data-nav-toggle aria-expanded="false" aria-controls="mobile-nav" aria-label="{{ $bn ? 'মেনু' : __('core::ui.nav.menu') }}">
                <svg data-nav-icon="open" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                <svg data-nav-icon="close" hidden width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>
    </div>

    <div id="mobile-nav" class="border-t border-[var(--border)] bg-[var(--bg)] xl:hidden" hidden>
        <nav class="wrap flex max-h-[calc(100dvh-4.5rem)] flex-col gap-1 overflow-y-auto py-4" aria-label="{{ $bn ? 'প্রধান (মোবাইল)' : 'Main (mobile)' }}">
            @foreach($nav as [$href, $label, $patterns])
                <a href="{{ $href }}" class="nav-link text-lg" data-nav-close @if($isActive($patterns)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
            @foreach($alts as $code => $href)
                @continue(app()->getLocale() === $code)
                <a href="{{ $href }}" hreflang="{{ $code }}" lang="{{ $code }}" class="nav-link sm:hidden">{{ __('core::ui.language.'.$code) }}</a>
            @endforeach
            <div class="mt-3 flex flex-col gap-3">
                <a href="{{ $submitUrl }}" class="btn btn-primary">{{ $bn ? 'আইডিয়া জমা দিন' : 'Submit an idea' }}</a>
                <a href="{{ $hireUrl }}" class="btn btn-secondary">{{ $bn ? 'ট্যালেন্ট নিন' : 'Hire talent' }}</a>
            </div>
        </nav>
    </div>
</header>
