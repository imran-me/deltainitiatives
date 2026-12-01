{{-- One feed post as a social card. Reactions post to feed.react via site-r3.js (keeps .post / data-react / data-n / data-total);
     members' comments go live at once, visitors' comments are held for moderation (feed.js, FeedCommentController).
     People's own words sit between user markers (see TextOverrides). Colours come from the site tokens, so light + dark both work. --}}
@php
    $counts = $post->reactionCounts();
    $viewer ??= \Modules\Publishing\Support\FeedViewer::from(request());
    $comments = $post->threads($viewer)->limit(3)->get();
    $threads = $post->threads($viewer)->count();
    $commentCount = $post->commentCount();
    $person = $post->as_member ? $post->submitter : null;
    $mine = $post->reactions->pluck('type')->all();
    $q = app()->getLocale() === 'bn' ? ['lang' => 'bn'] : [];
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
<article class="post feed-card" id="post-{{ $post->id }}" data-post="{{ $post->id }}" data-react-url="{{ route('feed.react', $post) }}">
    <header class="flex items-center gap-3 px-5 pt-4">
        @if($post->as_member)
            @include('publishing::feed.avatar', ['person' => $person, 'name' => $person?->name ?? $t('Former member', 'প্রাক্তন সদস্য')])
        @else
            <span class="post-av grid size-11 shrink-0 place-items-center rounded-full bg-white ring-1 ring-[var(--border)]" aria-hidden="true"><x-delta-mark loading="lazy" class="size-7" /></span>
        @endif
        <div class="min-w-0 flex-1 leading-tight">
            @if($post->as_member)
                <b class="block text-[0.95rem] text-[var(--heading)] wrap-anywhere"><!--user-->{{ $person?->name ?? $t('Former member', 'প্রাক্তন সদস্য') }}<!--/user--></b>
                @if($person?->public_headline)<span class="block text-xs leading-snug text-[var(--muted)]"><!--user-->{{ $person->public_headline }}<!--/user--></span>@endif
            @else
                <b class="block text-[0.95rem] text-[var(--heading)]">{{ $t('Delta Initiatives', 'ডেল্টা ইনিশিয়েটিভস') }}@if($post->is_demo) <span class="ml-1 rounded-full bg-[var(--surface-alt)] px-2 py-0.5 align-middle text-[0.65rem] font-semibold uppercase tracking-wide text-[var(--muted)] ring-1 ring-[var(--border)]">{{ $t('Sample post', 'নমুনা পোস্ট') }}</span>@endif</b>
            @endif
            <time class="text-xs text-[var(--muted)]" datetime="{{ $post->published_at?->toIso8601String() }}" title="{{ bn_digits($post->published_at?->format('j M Y, H:i')) }}">{{ bn_digits($post->published_at?->diffForHumans()) }} · {{ localized_date($post->published_at) }}</time>
        </div>
        @if($viewer->owns($post) || $viewer->canModerate())
            <details class="feed-menu" data-menu>
                <summary aria-label="{{ $t('Post options', 'পোস্টের অপশন') }}">⋯</summary>
                <div>
                    @if($viewer->owns($post))<button type="button" data-post-action="{{ route('feed.destroy', [$post] + $q) }}" data-method="DELETE" data-ask="deletePost">{{ $t('Delete post', 'পোস্ট মুছুন') }}</button>@endif
                    @if($viewer->canModerate())<button type="button" data-post-action="{{ route('feed.hide', [$post] + $q) }}" data-method="POST" data-ask="hidePost">{{ $t('Take off the feed', 'ফিড থেকে সরান') }}</button>@endif
                </div>
            </details>
        @endif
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
        <div class="post-body feed-text" data-clamp><!--user-->{{ \Modules\Publishing\Models\FeedPost::rich($bodyText) }}<!--/user--></div>
    @endif

    @if($post->image_key || $post->image_path)
        <div class="mt-3 bg-[var(--surface-alt)]">
            <x-publishing::picture :image="$post->image_key" :upload="$post->image_path" sizes="(max-width: 760px) 100vw, 680px" class="post-pic block max-h-[34rem] w-full object-cover" />
        </div>
    @endif

    @if($post->media->isNotEmpty())
        <div class="feed-media" data-media="{{ $post->media->count() }}">
            @foreach($post->media as $media)
                @if($media->type === 'video')
                    <video src="{{ $media->url() }}#t=0.1" controls playsinline muted preload="metadata" data-auto aria-label="{{ $t('Video in this post', 'এই পোস্টের ভিডিও') }}"></video>
                @else
                    <a href="{{ $media->url() }}" data-photo><img src="{{ $media->url() }}" alt="{{ $t('Photo in this post', 'এই পোস্টের ছবি') }}" width="{{ $media->width ?: 1200 }}" height="{{ $media->height ?: 900 }}" loading="lazy" decoding="async"></a>
                @endif
            @endforeach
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
            {{ $t('Likes and support:', 'পছন্দ ও সমর্থন:') }} <b data-total class="font-semibold text-[var(--text)]">{{ bn_digits($total) }}</b>
        </span>
        <button type="button" class="feed-count" data-open-comments><span data-comment-count>{{ bn_digits($commentCount) }}</span> <span data-comment-word data-one="{{ $t('comment', 'মন্তব্য') }}" data-many="{{ $t('comments', 'মন্তব্য') }}">{{ $t($commentCount === 1 ? 'comment' : 'comments', 'মন্তব্য') }}</span></button>
    </div>

    <div class="mx-3 mt-2 flex flex-wrap items-center gap-1 border-t border-[var(--border)] py-1.5" role="group" aria-label="{{ $t('Reactions', 'প্রতিক্রিয়া') }}">
        @foreach(\Modules\Publishing\Models\FeedPost::REACTIONS as $type => $label)
            <button type="button" data-react="{{ $type }}" aria-pressed="{{ in_array($type, $mine, true) ? 'true' : 'false' }}"
                    class="inline-flex min-h-11 flex-1 basis-2/5 items-center justify-center gap-1.5 rounded-lg px-2 py-2 text-sm sm:basis-0 font-semibold text-[var(--muted)] transition hover:bg-[var(--surface-alt)] aria-pressed:text-[var(--link)] aria-pressed:[&_svg]:text-[var(--proof-rule)] disabled:opacity-60">
                <svg class="size-[1.15rem] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $reactIcons[$type] !!}</svg>
                <span>{{ $bn ? $reactLabels[$type] : $label }}</span> <b data-n class="text-xs font-semibold tabular-nums">{{ ($counts[$type] ?? 0) > 0 ? bn_digits($counts[$type]) : '' }}</b>
            </button>
        @endforeach
        <button type="button" data-open-comments class="inline-flex min-h-11 flex-1 basis-2/5 items-center justify-center gap-1.5 rounded-lg px-2 py-2 text-sm sm:basis-0 font-semibold text-[var(--muted)] transition hover:bg-[var(--surface-alt)]">
            <svg class="size-[1.15rem] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5h16a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1h-8l-5 4v-4H4a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Z"/></svg>
            {{ $t('Comment', 'মন্তব্য') }}
        </button>
        <a href="{{ $shareUrl }}" data-copy-link data-url="{{ $shareUrl }}"
           class="share-copy inline-flex min-h-11 flex-1 basis-2/5 items-center justify-center gap-1.5 rounded-lg px-2 py-2 text-sm sm:basis-0 font-semibold text-[var(--muted)] transition hover:bg-[var(--surface-alt)]">
            <svg class="size-[1.15rem] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12v7a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-7M16 6l-4-4-4 4M12 2v13"/></svg>
            {{ $t('Share', 'শেয়ার') }}
        </a>
    </div>

    <details class="comments group border-t border-[var(--border)] px-4 py-1 sm:px-5" data-comments @if($formErr) open @endif>
        <summary class="flex min-h-11 cursor-pointer list-none items-center gap-2 text-sm font-semibold text-[var(--heading)]">
            <svg class="size-4 transition group-open:rotate-90" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
            <span>{{ $t('Comments', 'মন্তব্য') }} (<span data-comment-count>{{ bn_digits($commentCount) }}</span>)</span>
        </summary>
        @if($viewer->user)
            <form class="feed-reply" data-comment-form action="{{ route('feed.comments.store', [$post] + $q) }}">
                @include('publishing::feed.avatar', ['person' => $viewer->user, 'name' => $viewer->user->name])
                <div class="min-w-0 flex-1">
                    <label class="sr-only" for="c-m-{{ $post->id }}">{{ $t('Comment', 'মন্তব্য') }}</label>
                    <textarea id="c-m-{{ $post->id }}" name="body" rows="1" maxlength="1000" data-grow placeholder="{{ $t('Add a comment…', 'মন্তব্য লিখুন…') }}"></textarea>
                    <p class="feed-error" data-error role="alert" hidden></p>
                </div>
                <button class="btn btn-primary" disabled>{{ $t('Post', 'পোস্ট') }}</button>
            </form>
        @endif

        <div class="feed-sort" data-sort-box data-url="{{ route('feed.comments', [$post] + $q) }}" @if($threads < 2) hidden @endif>
            <label for="c-s-{{ $post->id }}">{{ $t('Sort by', 'সাজান') }}</label>
            <select id="c-s-{{ $post->id }}" data-sort>
                <option value="top">{{ $t('Most liked', 'সবচেয়ে পছন্দের') }}</option>
                <option value="new">{{ $t('Newest', 'সবচেয়ে নতুন') }}</option>
            </select>
        </div>
        <ul class="feed-thread" role="list" data-thread>
            @foreach($comments as $comment)
                @include('publishing::feed.comment')
            @endforeach
        </ul>
        @if($threads > $comments->count())
            <button type="button" class="feed-text-btn" data-more-comments>{{ $t('Show more comments', 'আরও মন্তব্য দেখুন') }}</button>
        @endif

        @unless($viewer->user)
        <div class="feed-guest">
            <p><a class="link" href="{{ route('feed.sign-in', $q) }}">{{ $t('Sign in', 'সাইন ইন') }}</a> {{ $t('or', 'অথবা') }} <a class="link" href="{{ route('admin.register', ['join' => 'feed']) }}">{{ $t('register', 'রেজিস্টার') }}</a> {{ $t('to reply. Or comment as a guest:', 'করে উত্তর দিন। অথবা অতিথি হিসেবে মন্তব্য করুন:') }}</p>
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
        </div>
        @endunless
    </details>
</article>
