{{--
    The founder's own ideas (owner, 1 Dec 2026). Data: $founderIdeas, $founderWords.
    They never went through the idea form: no receipt, score or stage here, and never the idea card.
    The registration date is always marked as the founder's; the fingerprint always shows the day it was made.
--}}
@php
    $bn = app()->getLocale() === 'bn';
@endphp
<x-ui.section id="founder" class="border-t border-[var(--border)]" :eyebrow="$founderWords['eyebrow']" :title="$founderWords['title']" :lead="$founderWords['lead']">
    <ul class="founder-list" role="list">
        @foreach($founderIdeas as $idea)
            @php
                $logo = $idea->logoUrl();
                $ownLogo = $idea->logo_path === \Modules\Publishing\Models\FounderIdea::BHABA_JAY_LOGO;
                $href = $idea->href();
                $newTab = ! $bn && $idea->isExternal();
                $facts = array_filter([
                    $founderWords['problem'] => $idea->text('problem'), $founderWords['idea'] => $idea->text('solution'),
                    $founderWords['result'] => $idea->text('status'), $founderWords['credit'] => $idea->text('credit'),
                    $founderWords['registered'] => $idea->text('registered'),
                ]);
            @endphp
            <li id="idea-{{ $idea->slug }}">
                <article class="card founder-card">
                    @if($logo)
                        <figure @class(['founder-plate', $ownLogo ? 'is-bhaba-jay' : 'is-logo'])>
                            <img src="{{ $logo }}" alt="{{ $idea->text('name') }}{{ $bn ? '' : ' logo' }}" @if($ownLogo) width="650" height="632" @endif loading="lazy" decoding="async">
                        </figure>
                    @elseif($idea->slug === 'eon' && ! $bn)
                        {{-- The same four steps as /impact/eon. Hollow squares: this is the design, not proof. --}}
                        <figure class="founder-plate">
                            <ol class="founder-steps" role="list"><li>Ask</li><li>Understand</li><li>Read the ERP</li><li>Answer</li></ol>
                            <figcaption class="micro">How it is designed to work</figcaption>
                        </figure>
                    @else
                        <div class="founder-plate" aria-hidden="true"><span class="founder-name">{{ $idea->text('name') }}</span></div>
                    @endif
                    <div class="founder-body">
                        <h3 class="text-h3">{{ $idea->text('name') }}</h3>
                        <p class="founder-tagline">{{ $idea->text('tagline') }}</p>
                        <dl class="founder-facts">
                            @foreach($facts as $label => $value)
                                <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                            @endforeach
                        </dl>
                        @if($idea->fingerprint && $idea->fingerprinted_at)
                            <div class="founder-print">
                                <p class="founder-print-label">{{ $founderWords['fingerprint'] }}</p>
                                <code lang="en">{{ $idea->fingerprint }}</code>
                                @php
                                    $day = $idea->fingerprinted_at->timezone(config('app.display_timezone'));
                                @endphp
                                <p>{{ $founderWords['made'] }} <time datetime="{{ $day->toDateString() }}">{{ $bn ? bn_digits($day->translatedFormat('j F Y')) : $day->format('j F Y') }}</time></p>
                                <details>
                                    <summary>{{ $founderWords['source'] }}</summary>
                                    <pre lang="en">{{ $idea->fingerprintText() }}</pre>
                                </details>
                            </div>
                        @endif
                        @if($href && $idea->text('link_label'))
                            <a class="link founder-go" href="{{ $href }}" @if($newTab) target="_blank" @endif @if($idea->isExternal()) rel="noopener noreferrer" @endif>{{ $idea->text('link_label') }}@if($newTab)<span class="sr-only"> (opens in a new tab)</span>@endif<span aria-hidden="true">&nbsp;→</span></a>
                        @endif
                    </div>
                </article>
            </li>
        @endforeach
    </ul>
</x-ui.section>
