{{--
    <x-ui.service-stack :services="$services" />
    Service lines as stacked folders that pile up as you scroll, the same motion as the portfolio
    "Achievements": every card is position: sticky below the header, each card's tab sits one step
    further right so the tabs line up as the cards stack, and a covered card fades toward the page
    (initServiceStacks in app.js sets --svc-h, --svc-top and each card's --dim).
    Left: a picture of the service from public/images/services/{slug}.(webp|jpg|png|svg); like every
    page image it can be replaced in the admin. Without one, the service icon is shown.
    Right: stage, title, outcome, deliverables and the two actions.
--}}
@props(['services', 'heading' => 'h3'])
@php
    $bn = app()->getLocale() === 'bn';
    $total = $services->count();
    $pad = fn ($v) => str_pad((string) $v, 2, '0', STR_PAD_LEFT);
    $imageFor = function (?string $slug): ?string {
        foreach (['webp', 'jpg', 'png', 'svg'] as $ext) {
            if ($slug && is_file(public_path("images/services/{$slug}.{$ext}"))) {
                return asset("images/services/{$slug}.{$ext}");
            }
        }

        return null;
    };
    $chip = ['project' => 'Project', 'monthly' => 'Monthly', 'research' => 'Research'];
@endphp
<div {{ $attributes->merge(['class' => 'svc-stack']) }} data-svc-stack style="--svc-n: {{ max(1, $total) }}">
    @foreach($services as $service)
        @php
            $num = $pad($loop->iteration);
            $title = ($bn ? $service->title_bn : null) ?: $service->title_en ?: $service->title;
            $outcome = ($bn ? $service->outcome_bn : null) ?: $service->outcome_en ?: $service->outcome;
            $deliverables = $service->deliverableList();
            $engagements = $service->engagementOptions();
            $image = $imageFor($service->slug);
            $href = route('services.show', $service->slug);
        @endphp
        <article class="svc-item" id="service-{{ $service->slug }}" style="--i: {{ $loop->index }}" aria-labelledby="svc-title-{{ $service->slug }}">
            <span class="svc-tab" aria-hidden="true"><b lang="en">{{ $num }}</b><span>{{ $title }}</span></span>

            <div class="svc-body">
                <div class="svc-media">
                    @if($image)
                        <img src="{{ $image }}" alt="{{ $bn ? $title.' — চিত্র' : 'Illustration: '.$title }}" width="640" height="400" loading="lazy" decoding="async">
                    @else
                        <span class="svc-media-icon" aria-hidden="true">
                            @if($service->icon)
                                <x-icon :name="$service->icon" :stroke="1.5" class="size-12" />
                            @else
                                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 4 21 20H3Z"/></svg>
                            @endif
                        </span>
                    @endif
                </div>

                <div class="svc-content">
                    <div class="svc-head-row">
                        <p class="svc-stage" lang="en">Service {{ $num }} / {{ $pad($total) }}</p>
                        @if(!empty($engagements))
                            <p class="svc-chips" lang="en">
                                @foreach($engagements as $key => $label)
                                    <span class="svc-mini-chip">{{ $chip[$key] ?? $label }}</span>
                                @endforeach
                            </p>
                        @endif
                    </div>

                    <{{ $heading }} class="svc-title" id="svc-title-{{ $service->slug }}">
                        <a href="{{ $href }}" class="hover:underline hover:underline-offset-4">{{ $title }}</a>
                    </{{ $heading }}>

                    @if($outcome)
                        <p class="svc-outcome">{{ $outcome }}</p>
                    @endif

                    @if(!empty($deliverables))
                        <p class="svc-sub">
                            {{ $bn ? 'মূল কাজসমূহ' : 'Deliverables' }}
                            <span class="svc-sub-meta">· {{ $bn ? 'ডেল্টা পরিচালিত' : 'Managed by Delta' }}</span>
                        </p>
                        <ul class="svc-points" role="list">
                            @foreach($deliverables as $item)
                                <li>{{ $item }}</li>
                            @endforeach
                        </ul>
                    @endif

                    <div class="svc-actions">
                        <a href="{{ $href }}" class="svc-btn">
                            <span>{{ $bn ? 'বিস্তারিত ও বিবরণ' : 'Details & Scope' }}</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                        </a>
                        <a href="{{ route('hire', ['service' => $service->slug]) }}" class="svc-link-secondary">
                            {{ $bn ? 'নির্দিষ্ট মূল্যের প্রস্তাব নিন' : 'Get a fixed quote' }}
                        </a>
                    </div>
                </div>
            </div>
        </article>
    @endforeach
</div>
