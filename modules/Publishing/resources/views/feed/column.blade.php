{{--
    /feed and /bn/feed (owner, 1 Dec 2026): the feed fills the large left area and starts at the top;
    the heading and announcements stay in view on the right. Approved members post from here;
    everyone else sees "Want to join us?". Script: resources/js/feed.js.
--}}
@php
    $bn = $bn ?? false;
    $t = fn ($en, $b) => $bn ? $b : $en;
    $q = $bn ? ['lang' => 'bn'] : [];
    $words = [
        'failed' => $t('Something went wrong. Please try again.', 'কিছু একটা সমস্যা হয়েছে। আবার চেষ্টা করুন।'),
        'signin' => $t('Please sign in again.', 'আবার সাইন ইন করুন।'),
        'slow' => $t('Please wait a moment, then try again.', 'একটু অপেক্ষা করে আবার চেষ্টা করুন।'),
        'posted' => $t('Your post is live.', 'আপনার পোস্ট প্রকাশিত হয়েছে।'),
        'pending' => $t('Sent. Your post will appear after approval.', 'পাঠানো হয়েছে। অনুমোদনের পর পোস্ট দেখা যাবে।'),
        'photos' => $t('Add up to 4 photos (JPG, PNG or WebP).', 'সর্বোচ্চ ৪টি ছবি দিন (JPG, PNG বা WebP)।'),
        'video' => $t('Use an MP4 or WebM video, up to 60 MB.', 'সর্বোচ্চ ৬০ এমবির MP4 বা WebM ভিডিও দিন।'),
        'either' => $t('Add photos or one video, not both.', 'ছবি অথবা একটি ভিডিও দিন, দুটো একসঙ্গে নয়।'),
        'uploading' => $t('Uploading…', 'আপলোড হচ্ছে…'),
        'ready' => $t('Ready to post', 'পোস্টের জন্য প্রস্তুত'),
        'remove' => $t('Remove', 'বাদ দিন'),
        'deletePost' => $t('Delete this post? This cannot be undone.', 'পোস্টটি মুছবেন? এটি আর ফেরানো যাবে না।'),
        'hidePost' => $t('Take this post off the feed? It is not deleted: a Super Admin can publish it again.', 'পোস্টটি ফিড থেকে সরাবেন? অ্যাডমিন থেকে আবার প্রকাশ করা যাবে।'),
        'removeComment' => $t('Remove this comment?', 'মন্তব্যটি সরাবেন?'),
        'save' => $t('Save', 'সেভ করুন'),
        'cancel' => $t('Cancel', 'বাতিল'),
        'reply' => $t('Post reply', 'উত্তর দিন'),
        'replyHint' => $t('Write a reply…', 'উত্তর লিখুন…'),
        'copied' => $t('Link copied', 'লিংক কপি হয়েছে'),
        'saved' => $t('Saved', 'সেভ হয়েছে'),
        'more' => $t('see more', 'আরও দেখুন'),
    ];
@endphp
<div class="feed-shell" id="posts" data-feed-page data-views data-feed data-words="{{ json_encode($words, JSON_UNESCAPED_UNICODE) }}"
     data-lang="{{ $bn ? 'bn' : 'en' }}" data-latest-url="{{ route('feed.latest') }}" data-latest="{{ $posts->first()?->published_at?->toIso8601String() }}">
    <div class="wrap feed-layout">
        <aside class="feed-side" aria-label="{{ $t('About the feed', 'ফিড সম্পর্কে') }}">
            <header class="feed-head">
                <p class="feed-live"><i aria-hidden="true"></i>{{ $t('Feed', 'ফিড') }}</p>
                <h1>{{ $t('What’s happening', 'কী ঘটছে') }}@if($bn)।@else<span aria-hidden="true">.</span>@endif</h1>
                <p>{{ $t('Updates, photos, videos and ideas. React, comment, share.', 'আপডেট, ছবি, ভিডিও ও আইডিয়া। প্রতিক্রিয়া জানান, মন্তব্য করুন, শেয়ার করুন।') }}</p>
            </header>

            @if($announcements->isNotEmpty())
                <section class="feed-panel" aria-labelledby="feed-news">
                    <h2 id="feed-news" class="micro">{{ $t('Announcements', 'ঘোষণা') }}</h2>
                    <ul class="feed-news" role="list">
                        @foreach($announcements as $item)
                            <li>
                                <b>{{ $item->text('title') }}</b>
                                @if($item->text('body'))<p>{{ $item->text('body') }}</p>@endif
                                @if($item->href() && $item->text('link_label'))
                                    <a class="link" href="{{ $item->href() }}" @if(! str_starts_with($item->href(), url('/'))) target="_blank" rel="noopener noreferrer" @endif><span class="feed-news-label">{{ $item->text('link_label') }}</span> <span aria-hidden="true">→</span></a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <section class="feed-panel feed-wide-only" aria-labelledby="feed-about">
                <h2 id="feed-about" class="flex items-center gap-2.5 text-[0.95rem] font-bold text-[var(--heading)]"><span class="grid size-9 place-items-center rounded-full bg-white ring-1 ring-[var(--border)]"><x-delta-mark loading="lazy" class="size-6" /></span>{{ $t('Delta Initiatives', 'ডেল্টা ইনিশিয়েটিভস') }}</h2>
                <p>{{ $t('We back ideas that solve a real problem for someone who will pay, and build them with vetted student teams.', 'যে আইডিয়া কারও আসল সমস্যার সমাধান করে এবং যার জন্য কেউ টাকা দেবে, আমরা তার পাশে থাকি।') }}</p>
                <a class="link" href="{{ localized_route('ideas.create') }}">{{ $t('Submit an idea', 'আইডিয়া জমা দিন') }} <span aria-hidden="true">→</span></a>
            </section>

            <details class="feed-panel feed-rules">
                <summary>{{ $t('House rules', 'নিয়ম') }}</summary>
                <ul role="list">
                    <li>{{ $t('Reactions and likes don’t show who made them.', 'প্রতিক্রিয়া ও পছন্দ কে দিয়েছেন তা দেখানো হয় না।') }}</li>
                    <li>{{ $t('Members comment under their own name. Guest comments appear after a moderator approves them.', 'সদস্যরা নিজের নামে মন্তব্য করেন। অতিথিদের মন্তব্য মডারেটর অনুমোদনের পর দেখা যায়।') }}</li>
                    <li>{{ $t('We list a partner only after an agreement is signed.', 'চুক্তি সই হওয়ার পরই আমরা কোনো অংশীদারের নাম দিই।') }}</li>
                </ul>
            </details>
        </aside>

        <div class="feed-main">
            <h2 class="sr-only">{{ $t('Posts', 'পোস্ট') }}</h2>
            <x-flash />
            @include('publishing::feed.composer')

            <div class="feed-tabs" role="group" aria-label="{{ $t('View', 'দেখুন') }}">
                <button type="button" data-view-btn="list" aria-pressed="true">{{ $t('Posts', 'পোস্ট') }}</button>
                <button type="button" data-view-btn="grid" aria-pressed="false">{{ $t('Photos', 'ছবি') }}</button>
            </div>

            <div data-view="list">
                <div class="feed-list" id="feed-list">
                    @forelse($posts as $post)
                        @include('publishing::partials.post', ['post' => $post])
                    @empty
                        <x-ui.empty-state :title="$t('No updates yet.', 'এখনও কোনো আপডেট নেই।')" :body="$t('Check back soon.', 'শিগগিরই আবার দেখুন।')" />
                    @endforelse
                </div>
                @if($posts->hasMorePages())
                    <div class="mt-6 flex items-center justify-center gap-2 text-sm text-[var(--muted)] [&.done]:hidden" data-feed-more data-next="{{ $posts->nextPageUrl() }}&partial=1" aria-live="polite">
                        <span class="size-4 animate-spin rounded-full border-2 border-[var(--border)] border-t-[var(--link)]" aria-hidden="true"></span> {{ $t('Loading more…', 'আরও লোড হচ্ছে…') }}
                    </div>
                    <noscript><p class="mt-6 text-center"><a class="link" href="{{ $posts->nextPageUrl() }}">{{ $t('Older posts →', 'পুরোনো পোস্ট →') }}</a></p></noscript>
                @endif
            </div>

            @include('publishing::partials.feed-grid')
        </div>
    </div>

    <button type="button" class="feed-new" data-feed-new hidden>↑ {{ $t('New posts', 'নতুন পোস্ট') }}</button>
    <p class="feed-toast" data-feed-toast role="status" hidden></p>

    <dialog class="feed-viewer" data-feed-viewer aria-label="{{ $t('Photo', 'ছবি') }}">
        <button type="button" class="feed-x" data-close autofocus aria-label="{{ $t('Close', 'বন্ধ করুন') }}">✕</button>
        <div data-viewer-photo></div>
    </dialog>
</div>

@push('scripts')
    @vite('resources/js/feed.js')
@endpush
