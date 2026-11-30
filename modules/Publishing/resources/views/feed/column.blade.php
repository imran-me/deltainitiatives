{{-- Shared feed body for /feed and /bn/feed: a centred column of post cards + a side panel, Posts / Photos switch. --}}
@php($t = fn ($en, $b) => ($bn ?? false) ? $b : $en)
<section class="section-pad tone-mist" id="posts" data-feed-page data-views>
    <div class="wrap">
        <div class="mb-6 lg:mx-auto lg:max-w-[calc(42rem+18rem+2rem)]">
        <div class="inline-flex rounded-full border border-[var(--border)] bg-[var(--surface)] p-1 text-sm font-semibold" role="group" aria-label="{{ $t('View', 'দেখুন') }}">
            <button type="button" data-view-btn="list" aria-pressed="true" class="min-h-11 rounded-full px-4 py-1.5 text-[var(--muted)] aria-pressed:bg-[var(--heading)] aria-pressed:text-[var(--bg)]">{{ $t('Posts', 'পোস্ট') }}</button>
            <button type="button" data-view-btn="grid" aria-pressed="false" class="min-h-11 rounded-full px-4 py-1.5 text-[var(--muted)] aria-pressed:bg-[var(--heading)] aria-pressed:text-[var(--bg)]">{{ $t('Photos', 'ছবি') }}</button>
        </div>
        </div>

        <div class="grid grid-cols-[minmax(0,1fr)] items-start gap-8 lg:grid-cols-[minmax(0,42rem)_18rem] lg:justify-center" data-view="list">
            <div class="min-w-0">
                <h2 class="sr-only">{{ $t('Posts', 'পোস্ট') }}</h2>
                <x-flash />
                <div class="space-y-5" id="feed-list">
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
                    <noscript><p class="mt-6 text-center"><a href="{{ $posts->nextPageUrl() }}">{{ $t('Older posts →', 'পুরোনো পোস্ট →') }}</a></p></noscript>
                @endif
            </div>

            <aside class="space-y-5 lg:sticky lg:top-24">
                <div class="rounded-2xl border border-[var(--border)] bg-[var(--surface)] p-5">
                    <div class="flex items-center gap-3">
                        <span class="grid size-12 place-items-center rounded-full bg-white ring-1 ring-[var(--border)]"><x-delta-mark loading="lazy" class="size-8" /></span>
                        <div><b class="block text-[var(--heading)]">{{ $t('Delta Initiatives', 'ডেল্টা ইনিশিয়েটিভস') }}</b><span class="text-xs text-[var(--muted)]">{{ $t('Think tank · research · venture studio', 'থিঙ্ক ট্যাংক · গবেষণা · ভেঞ্চার স্টুডিও') }}</span></div>
                    </div>
                    <p class="mt-4 text-sm text-[var(--text)]">{{ $t('We back ideas that solve a real problem for someone who will pay, and build them with vetted student teams.', 'যে আইডিয়া কারও আসল সমস্যার সমাধান করে এবং যার জন্য কেউ টাকা দেবে, আমরা সেটার পাশে দাঁড়াই এবং যাচাই করা শিক্ষার্থী দল দিয়ে তা তৈরি করি।') }}</p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <x-ui.button size="sm" :href="localized_route('ideas.create')">{{ $t('Submit an idea', 'আইডিয়া জমা দিন') }}</x-ui.button>
                        <x-ui.button size="sm" variant="secondary" :href="localized_route('about')">{{ $t('About us', 'আমাদের সম্পর্কে') }}</x-ui.button>
                    </div>
                </div>
                <div class="rounded-2xl border border-[var(--border)] bg-[var(--surface)] p-5 text-sm">
                    <p class="micro">{{ $t('House rules', 'নিয়ম') }}</p>
                    <ul class="mt-3 space-y-2 text-[var(--text)]">
                        <li class="flex gap-2"><span class="mt-1.5 size-2 shrink-0 bg-[var(--heading)]"></span>{{ $t('Reactions are anonymous.', 'প্রতিক্রিয়া বেনামি।') }}</li>
                        <li class="flex gap-2"><span class="mt-1.5 size-2 shrink-0 bg-[var(--heading)]"></span>{{ $t('Comments appear after a moderator approves them.', 'মডারেটর অনুমোদনের পর মন্তব্য প্রকাশিত হয়।') }}</li>
                        <li class="flex gap-2"><span class="mt-1.5 size-2 shrink-0 bg-[var(--heading)]"></span>{{ $t('We list a partner only after an agreement is signed.', 'চুক্তি সই হওয়ার পরই আমরা কোনো অংশীদারের নাম দিই।') }}</li>
                    </ul>
                </div>
            </aside>
        </div>

        @include('publishing::partials.feed-grid')
    </div>
</section>
