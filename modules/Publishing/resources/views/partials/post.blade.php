{{-- One feed post as a social card. Reactions post to feed.react via site-r3.js (keeps .post / data-react / data-n / data-total);
     comments post to feed.comment and are held for moderation. Colours come from the site tokens, so light + dark both work. --}}
@php
    $counts = $post->reactionCounts();
    $comments = $post->approvedComments;
    $bn = app()->getLocale() === 'bn';
    $t = fn ($en, $b) => $bn ? $b : $en;
    $reactLabels = ['like' => 'পছন্দ', 'insightful' => 'অন্তর্দৃষ্টি', 'support' => 'সমর্থন'];
    $reactIcons = [
        'like' => '<path d="M7 10v11H3V10h4Zm2 11h8.3a2 2 0 0 0 2-1.6l1.4-7A2 2 0 0 0 18.7 10H14V5.5A2.5 2.5 0 0 0 11.5 3L9 10v11Z"/>',
        'insightful' => '<path d="M9 18h6M10 21h4M12 3a6 6 0 0 0-3.6 10.8c.6.5 1 1.2 1 2V16h5.2v-.2c0-.8.4-1.5 1-2A6 6 0 0 0 12 3Z"/>',
        'support' => '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z"/>',
    ];
    $formErr = $errors->any() && (int) old('post_id') === $post->id;
    $total = array_sum($counts);
    $shareUrl = localized_route('feed.index').'#post-'.$post->id;
@endphp
<article class="post overflow-hidden rounded-2xl border border-[var(--border)] bg-[var(--surface)] shadow-[0_1px_2px_rgb(10_31_78/0.06)]" id="post-{{ $post->id }}" data-post="{{ $post->id }}" data-react-url="{{ route('feed.react', $post) }}">
    <header class="flex items-center gap-3 px-5 pt-4">
        <span class="post-av grid size-11 shrink-0 place-items-center rounded-full bg-white ring-1 ring-[var(--border)]" aria-hidden="true"><x-delta-mark loading="lazy" class="size-7" /></span>
        <div class="min-w-0 leading-tight">
            <b class="block text-[0.95rem] text-[var(--heading)]">{{ $t('Delta Initiatives', 'ডেল্টা ইনিশিয়েটিভস') }}@if($post->is_demo) <span class="ml-1 rounded-full bg-[var(--surface-alt)] px-2 py-0.5 align-middle text-[0.65rem] font-semibold uppercase tracking-wide text-[var(--muted)] ring-1 ring-[var(--border)]">{{ $t('Sample post', 'নমুনা পোস্ট') }}</span>@endif</b>
            <time class="text-xs text-[var(--muted)]" datetime="{{ $post->published_at?->toIso8601String() }}" title="{{ bn_digits($post->published_at?->format('j M Y, H:i')) }}">{{ bn_digits($post->published_at?->diffForHumans()) }} · {{ localized_date($post->published_at) }}</time>
        </div>
    </header>

    @php
        // /bn/feed: when a body holds both languages (split on the blank line), show the Bangla paragraph(s) first. /feed keeps the stored order.
        $bodyText = (string) $post->body;
        if ($bn ?? false) {
            $parts = preg_split('/\R\s*\R/u', trim($bodyText)) ?: [];
            $isBn = fn ($p) => (bool) preg_match('/\p{Bengali}/u', $p);
            if (count($parts) > 1 && collect($parts)->contains($isBn)) {
                $bodyText = collect($parts)->sortBy(fn ($p) => $isBn($p) ? 0 : 1)->values()->implode("

"); // stable: keeps order inside each group
            }
        }
    @endphp
    @if($post->body)
        <div class="post-body whitespace-pre-line px-5 pt-3 text-[0.97rem] leading-relaxed text-[var(--text)]">{{ $bodyText }}</div>
    @endif

    @if($post->image_key || $post->image_path)
        <div class="mt-3 bg-[var(--surface-alt)]">
            <x-publishing::picture :image="$post->image_key" :upload="$post->image_path" sizes="(max-width: 760px) 100vw, 680px" class="post-pic block max-h-[34rem] w-full object-cover" />
        </div>
    @endif

    @if($post->link_url)
        <a class="post-link mx-5 mt-3 flex items-center gap-3 rounded-xl border border-[var(--border)] bg-[var(--surface-alt)] px-4 py-3 transition hover:border-[var(--link)]" href="{{ $post->link_url }}">
            <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-[var(--surface)] text-[var(--link)] ring-1 ring-[var(--border)]"><x-icon name="arrow-right" class="size-4" /></span>
            <span class="min-w-0"><span class="micro block">{{ $t('Read', 'পড়ুন') }}</span><b class="block text-sm leading-relaxed wrap-anywhere text-[var(--heading)]">{{ $post->link_title ?: $post->link_url }}</b></span>
        </a>
    @endif

    <div class="flex items-center justify-between px-5 pt-3 text-xs text-[var(--muted)]">
        <span class="post-stats inline-flex items-center gap-1.5" @if($total === 0) hidden @endif>
            <span class="flex -space-x-1" aria-hidden="true">
                <span class="grid size-[1.15rem] place-items-center rounded-full bg-[var(--proof-rule)] text-white ring-2 ring-[var(--surface)]"><svg class="size-2.5" viewBox="0 0 24 24" fill="currentColor">{!! $reactIcons['like'] !!}</svg></span>
                <span class="grid size-[1.15rem] place-items-center rounded-full bg-[var(--color-green-600)] text-white ring-2 ring-[var(--surface)]"><svg class="size-2.5" viewBox="0 0 24 24" fill="currentColor">{!! $reactIcons['support'] !!}</svg></span>
            </span>
            <b data-total class="font-semibold text-[var(--text)]">{{ bn_digits($total) }}</b> {{ $t('likes and support', 'পছন্দ ও সমর্থন') }}
        </span>
        <span>{{ bn_digits($comments->count()) }} {{ $t($comments->count() === 1 ? 'comment' : 'comments', 'মন্তব্য') }}</span>
    </div>

    <div class="mx-3 mt-2 flex flex-wrap items-center gap-1 border-t border-[var(--border)] py-1.5" role="group" aria-label="{{ $t('Reactions', 'প্রতিক্রিয়া') }}">
        @foreach(\Modules\Publishing\Models\FeedPost::REACTIONS as $type => $label)
            <button type="button" data-react="{{ $type }}" aria-pressed="false"
                    class="inline-flex min-h-11 flex-1 basis-2/5 items-center justify-center gap-1.5 rounded-lg px-2 py-2 text-sm sm:basis-0 font-semibold text-[var(--muted)] transition hover:bg-[var(--surface-alt)] aria-pressed:text-[var(--link)] aria-pressed:[&_svg]:text-[var(--proof-rule)] disabled:opacity-60">
                <svg class="size-[1.15rem] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $reactIcons[$type] !!}</svg>
                <span>{{ $bn ? $reactLabels[$type] : $label }}</span> <b data-n class="text-xs font-semibold tabular-nums">{{ ($counts[$type] ?? 0) > 0 ? bn_digits($counts[$type]) : '' }}</b>
            </button>
        @endforeach
        <a href="{{ $shareUrl }}" data-copy-link data-url="{{ $shareUrl }}"
           class="share-copy inline-flex min-h-11 flex-1 basis-2/5 items-center justify-center gap-1.5 rounded-lg px-2 py-2 text-sm sm:basis-0 font-semibold text-[var(--muted)] transition hover:bg-[var(--surface-alt)]">
            <svg class="size-[1.15rem] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12v7a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-7M16 6l-4-4-4 4M12 2v13"/></svg>
            {{ $t('Share', 'শেয়ার') }}
        </a>
    </div>

    <details class="comments group border-t border-[var(--border)] bg-[var(--surface-alt)] px-5 py-1" @if($formErr) open @endif>
        <summary class="flex min-h-11 cursor-pointer list-none items-center gap-2 text-sm font-semibold text-[var(--heading)]">
            <svg class="size-4 transition group-open:rotate-90" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
            {{ $t('Comments', 'মন্তব্য') }} ({{ bn_digits($comments->count()) }})
        </summary>
        @if($comments->isNotEmpty())
            <ul class="c-list mt-3 space-y-2.5">
                @foreach($comments as $comment)
                    <li class="flex gap-2.5">
                        <span class="grid size-8 shrink-0 place-items-center rounded-full bg-[var(--surface)] text-[0.7rem] font-semibold text-[var(--heading)] ring-1 ring-[var(--border)]">{{ initials($comment->name) }}</span>
                        <div class="rounded-2xl rounded-tl-sm bg-[var(--surface)] px-3 py-2 text-sm ring-1 ring-[var(--border)]"><b class="block text-[var(--heading)]">{{ $comment->name }}</b><span class="text-[var(--text)]">{{ $comment->body }}</span></div>
                    </li>
                @endforeach
            </ul>
        @endif
        <form method="POST" action="{{ route('feed.comment', $post) }}" class="c-form mt-4 space-y-3 pb-2" data-guard novalidate>
            @csrf
            <x-honeypot />
            <input type="hidden" name="post_id" value="{{ $post->id }}">
            <div class="grid gap-3 sm:grid-cols-[12rem_1fr]">
                <div><label class="text-xs font-semibold text-[var(--muted)]" for="c-n-{{ $post->id }}">{{ $t('Name', 'নাম') }}</label><input class="field-control mt-1" id="c-n-{{ $post->id }}" name="name" required @if($formErr) aria-invalid="true" aria-describedby="c-err-{{ $post->id }}" @endif maxlength="80" value="{{ (int) old('post_id') === $post->id ? old('name') : '' }}"></div>
                <div><label class="text-xs font-semibold text-[var(--muted)]" for="c-b-{{ $post->id }}">{{ $t('Comment', 'মন্তব্য') }}</label><textarea class="field-control mt-1" id="c-b-{{ $post->id }}" name="body" rows="2" required @if($formErr) aria-invalid="true" aria-describedby="c-err-{{ $post->id }}" @endif maxlength="1000">{{ (int) old('post_id') === $post->id ? old('body') : '' }}</textarea></div>
            </div>
            @if($formErr)
                <p class="text-sm font-semibold text-[#F42A41]" id="c-err-{{ $post->id }}" role="alert">{{ $errors->first() }}</p>
            @endif
            <x-turnstile />
            <div class="flex flex-wrap items-center gap-3">
                <x-ui.button variant="secondary" size="sm" data-loading-text="{{ $t('Sending…', 'পাঠানো হচ্ছে…') }}">{{ $t('Post comment', 'মন্তব্য করুন') }}</x-ui.button>
                <p class="text-xs text-[var(--muted)]">{{ $t('Comments appear after a moderator approves them.', 'মডারেটর অনুমোদনের পর মন্তব্য প্রকাশিত হয়।') }}</p>
            </div>
        </form>
    </details>
</article>
