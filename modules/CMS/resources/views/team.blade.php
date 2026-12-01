{{--
    /our-team (owner, 1 Dec 2026). Layout follows the owner's reference (Epal Global Education team page) in Delta's colours:
    photo tiles + counts, area filters with counts, photo cards with a profile window. No "leaders" section.
    The founder card is 30% wider than a co-founder card. Real, published people only. Photos always in full colour.
    The area is the text in brackets in the role: "Co-founder (Administration)" → Administration.
--}}
@php
    $bn = app()->getLocale() === 'bn';
    $num = fn ($n) => $bn ? bn_digits($n) : $n;
    $isFounder = fn ($m) => strtolower(trim((string) $m->role)) === 'founder';
    $members = collect($team)->reject(fn ($m) => (bool) $m->is_demo)->sortBy(fn ($m) => $isFounder($m) ? 0 : 1)->values()
        ->map(function ($m) use ($bn, $isFounder) {
            $role = trim((string) (($bn ? $m->role_bn : null) ?: $m->role));
            $area = preg_match('/^(.*?)\s*\((.+)\)\s*$/u', $role, $x) ? trim($x[2]) : null;

            return (object) [
                'slug' => \Illuminate\Support\Str::slug($m->name), 'name' => ($bn ? $m->name_bn : null) ?: $m->name,
                'nameLang' => $bn && ! filled($m->name_bn) ? 'en' : null, 'roleLang' => $bn && ! filled($m->role_bn) ? 'en' : null,
                'title' => $area ? trim($x[1]) : $role, 'area' => $area, 'founder' => $isFounder($m),
                'photo' => $m->photoUrl(), 'cardPhoto' => $isFounder($m) ? $m->widePhotoUrl() : $m->photoUrl(), 'bio' => ($bn ? $m->bio_bn : null) ?: $m->bio,
                'bioLang' => $bn && ! filled($m->bio_bn) ? 'en' : null,
                'links' => array_filter(['LinkedIn' => $m->linkedin_url, 'GitHub' => $m->github_url, 'Facebook' => $m->facebook_url, 'Portfolio' => $m->portfolio_url]),
            ];
        });
    $tag = fn ($m) => $m->area ?: $m->title;
    $groups = $members->groupBy($tag);
    $areas = $members->pluck('area')->filter()->unique()->count();
@endphp
<x-layouts.public
    :title="$bn ? 'আমাদের টিম' : 'Our Team'"
    :description="$bn ? 'ডেল্টা ইনিশিয়েটিভস যাঁরা চালান।' : 'Meet the founder and co-founders of Delta Initiatives.'">

    <section class="team-hero" aria-labelledby="team-title">
        <div class="wrap team-hero-grid">
            <div>
                <p class="micro">{{ $bn ? 'আমাদের টিম' : 'Our Team' }}</p>
                @if($bn)
                    <h1 id="team-title" class="team-title mt-4">যাঁরা <em>ডেল্টা চালান।</em></h1>
                @else
                    <h1 id="team-title" class="team-title mt-4">The people <em>behind Delta.</em></h1>
                @endif
                @if($members->isNotEmpty())
                    <ul class="team-stats" role="list">
                        <li><b>{{ $num($members->count()) }}</b><span>{{ $bn ? 'জন' : ($members->count() === 1 ? 'person' : 'people') }}</span></li>
                        @if($areas)<li><b>{{ $num($areas) }}</b><span>{{ $bn ? 'বিভাগ' : ($areas === 1 ? 'area' : 'areas') }}</span></li>@endif
                    </ul>
                @endif
            </div>
            @php($faces = $members->filter(fn ($m) => $m->photo)->take(6))
            @if($faces->isNotEmpty())
                {{-- The same people are named in the cards below, so these tiles are decorative. --}}
                <div @class(['team-faces', 'is-three' => $faces->count() > 4]) aria-hidden="true">
                    @foreach($faces as $m)
                        <span><img src="{{ $m->photo }}" alt="" width="480" height="600" decoding="async"></span>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    @if($members->isNotEmpty())
        <section class="team-panel" id="team" aria-labelledby="team-list-title">
            <div class="wrap">
                <h2 id="team-list-title" class="text-h2">@if($bn)আমাদের <em class="team-mark">টিম।</em>@else Meet the <em class="team-mark">team.</em>@endif</h2>

                @if($groups->count() > 1)
                    <div class="team-filters" role="group" aria-label="{{ $bn ? 'বিভাগ অনুযায়ী দেখুন' : 'Filter by area' }}" data-team-filters hidden>
                        <button type="button" data-team-filter="" aria-pressed="true">{{ $bn ? 'সবাই' : 'All' }} <span>{{ $num($members->count()) }}</span></button>
                        @foreach($groups as $label => $people)
                            <button type="button" data-team-filter="{{ $label }}" aria-pressed="false"><bdi @if($people[0]->roleLang) lang="en" @endif>{{ $label }}</bdi> <span>{{ $num($people->count()) }}</span></button>
                        @endforeach
                    </div>
                @endif

                <ul class="team-cards" role="list" data-team-cards>
                    @foreach($members as $m)
                        <li @class(['team-card', 'is-founder' => $m->founder]) data-team-group="{{ $tag($m) }}">
                            <a href="#{{ $m->slug }}" class="team-open" data-team-open="profile-{{ $m->slug }}" aria-haspopup="dialog">
                                @if($m->cardPhoto)
                                    <img src="{{ $m->cardPhoto }}" alt="" @if($m->cardPhoto === $m->photo) width="960" height="1200" @else width="1248" height="1200" @endif decoding="async">
                                @else
                                    <span class="team-initials" aria-hidden="true">{{ initials($m->name) }}</span>
                                @endif
                                <span class="team-tag" @if($m->roleLang) lang="en" @endif>{{ $tag($m) }}</span>
                                <span class="team-cap">
                                    <span class="team-name" @if($m->nameLang) lang="en" @endif>{{ $m->name }}</span>
                                    <span class="team-role" @if($m->roleLang) lang="en" @endif>{{ $m->title }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        @foreach($members as $m)
            <dialog class="team-dialog" id="profile-{{ $m->slug }}" data-slug="{{ $m->slug }}" aria-labelledby="name-{{ $m->slug }}">
                {{-- First in the window: it gets the focus, so the profile opens at the top, and it stays on screen while the bio scrolls. --}}
                <button type="button" class="team-close" data-team-close autofocus aria-label="{{ $bn ? 'বন্ধ করুন' : 'Close' }}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
                <div class="team-dialog-in">
                    @if($m->photo)
                        <img src="{{ $m->photo }}" alt="{{ $m->name }}" @if($m->nameLang) lang="en" @endif width="960" height="1200" loading="lazy" decoding="async">
                    @else
                        <span class="team-initials" aria-hidden="true">{{ initials($m->name) }}</span>
                    @endif
                    <div class="team-dialog-copy">
                        <p class="team-dialog-tag" @if($m->roleLang) lang="en" @endif>{{ $tag($m) }}</p>
                        <h2 id="name-{{ $m->slug }}" @if($m->nameLang) lang="en" @endif>{{ $m->name }}</h2>
                        <p class="team-dialog-role"><span @if($m->roleLang) lang="en" @endif>{{ $m->title }}</span> · {{ $bn ? 'ডেল্টা ইনিশিয়েটিভস' : 'Delta Initiatives' }}</p>
                        @if(filled($m->bio))<p class="team-dialog-bio" @if($m->bioLang) lang="{{ $m->bioLang }}" @endif>{{ $m->bio }}</p>@endif
                        @php($ideasLink = $m->founder && ! $bn && ($founderIdeas ?? false))
                        @if($m->links || $ideasLink)
                            <ul class="team-links" role="list">
                                @if($ideasLink)<li><a href="{{ route('public-ideas.index') }}#founder">See founder's ideas</a></li>@endif
                                @foreach($m->links as $label => $href)
                                    <li><a href="{{ $href }}" target="_blank" rel="noopener noreferrer">{{ $label }}</a></li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            </dialog>
        @endforeach
    @endif
</x-layouts.public>
