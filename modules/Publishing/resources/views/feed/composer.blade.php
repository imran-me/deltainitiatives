{{-- Approved members: the post box. Everyone else: how to join. --}}
@if($viewer->canPost())
    <form class="feed-card feed-composer" data-composer action="{{ route('feed.store', $q) }}" data-uploads="{{ route('feed.uploads', $q) }}" novalidate>
        <div class="feed-row">
            @include('publishing::feed.avatar', ['person' => $viewer->user, 'name' => $viewer->user->name])
            <div class="min-w-0 flex-1">
                <label class="sr-only" for="feed-body">{{ $t('Write a post', 'পোস্ট লিখুন') }}</label>
                <textarea id="feed-body" name="body" rows="2" maxlength="2000" data-grow placeholder="{{ $t('Share an update, a photo or a video…', 'আপডেট, ছবি বা ভিডিও শেয়ার করুন…') }}"></textarea>
            </div>
        </div>
        <div class="feed-previews" data-previews hidden></div>
        <div class="feed-progress" data-video-box hidden>
            <p><b data-video-name></b> <span data-video-state></span></p>
            <progress max="100" value="0" aria-label="{{ $t('Video upload', 'ভিডিও আপলোড') }}"></progress>
            <button type="button" class="feed-text-btn" data-video-remove>{{ $t('Remove', 'বাদ দিন') }}</button>
        </div>
        <div class="feed-tools">
            <label class="feed-tool"><input type="file" accept="image/jpeg,image/png,image/webp" multiple data-photos><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="9" cy="10" r="1.6"/><path d="m4 18 5-5 3.5 3.5L16 13l4 4"/></svg>{{ $t('Photo', 'ছবি') }}</label>
            <label class="feed-tool"><input type="file" accept="video/mp4,video/webm" data-video><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="6" width="12" height="12" rx="3"/><path d="m15 11 6-3v8l-6-3"/></svg>{{ $t('Video', 'ভিডিও') }}</label>
            <button type="button" class="feed-tool" data-open-profile>{{ $t('Public profile', 'পাবলিক প্রোফাইল') }}</button>
            <span class="feed-send">
                @if($viewer->canModerate())
                    <label class="sr-only" for="feed-as">{{ $t('Post as', 'যে নামে পোস্ট করবেন') }}</label>
                    <select id="feed-as" name="as">
                        <option value="member">{{ $t('As me', 'আমার নামে') }}</option>
                        <option value="delta">{{ $t('As Delta', 'ডেল্টার নামে') }}</option>
                    </select>
                @endif
                <button class="btn btn-primary" data-send disabled>{{ $t('Post', 'পোস্ট') }}</button>
            </span>
        </div>
        @unless($viewer->canModerate())<p class="feed-note">{{ $t('Your post appears after an admin approves it.', 'অ্যাডমিন অনুমোদন করলে আপনার পোস্ট দেখা যাবে।') }}</p>@endunless
    </form>
@elseif($viewer->user)
    <div class="feed-card feed-join">
        <div><h2>{{ $t('Join the conversation', 'আলোচনায় যোগ দিন') }}</h2>
        <p>{{ $t('You can comment and reply. To post here, ask an admin for posting access.', 'আপনি মন্তব্য ও উত্তর দিতে পারেন। পোস্ট করতে চাইলে অ্যাডমিনকে বলুন।') }}</p></div>
        <div class="feed-join-btns"><button type="button" class="btn btn-secondary" data-open-profile>{{ $t('Public profile', 'পাবলিক প্রোফাইল') }}</button></div>
    </div>
@else
    <div class="feed-card feed-join">
        <div><h2>{{ $t('Want to join us?', 'আমাদের সঙ্গে যোগ দিতে চান?') }}</h2>
        <p>{{ $t('Register to post, comment and reply. An admin approves new members first.', 'পোস্ট, মন্তব্য ও উত্তর দিতে রেজিস্টার করুন। নতুন সদস্যদের আগে একজন অ্যাডমিন অনুমোদন করেন।') }}</p></div>
        <div class="feed-join-btns">
            <a class="btn btn-primary" href="{{ route('admin.register', ['join' => 'feed']) }}">{{ $t('Register', 'রেজিস্টার') }}</a>
            <a class="btn btn-secondary" href="{{ route('feed.sign-in', $q) }}">{{ $t('Sign in', 'সাইন ইন') }}</a>
        </div>
    </div>
@endif

@if($viewer->user)
    <dialog class="feed-dialog" data-profile-dialog aria-labelledby="feed-profile-title">
        <form data-profile action="{{ route('feed.profile', $q) }}">
            <button type="button" class="feed-x" data-close aria-label="{{ $t('Close', 'বন্ধ করুন') }}">✕</button>
            <h2 id="feed-profile-title">{{ $t('Your public profile', 'আপনার পাবলিক প্রোফাইল') }}</h2>
            <p class="feed-note">{{ $t('Anyone can see this beside your posts and comments.', 'আপনার পোস্ট ও মন্তব্যের পাশে এটি সবাই দেখতে পাবেন।') }}
                @if($viewer->user->hasPermission('dashboard.view')){{ $t('Your staff photo, e-mail and phone are never shown here.', 'স্টাফ ছবি, ই-মেইল ও ফোন এখানে দেখানো হয় না।') }}@else{{ $t('Your e-mail and phone are never shown here.', 'ই-মেইল ও ফোন এখানে দেখানো হয় না।') }}@endif</p>
            <div class="feed-row mt-4">
                @include('publishing::feed.avatar', ['person' => $viewer->user, 'name' => $viewer->user->name])
                <b class="self-center text-[var(--heading)]"><!--user-->{{ $viewer->user->name }}<!--/user--></b>
            </div>
            <label for="feed-headline">{{ $t('Headline (optional)', 'পরিচিতি (ঐচ্ছিক)') }}</label>
            <!--user--><input class="field-control" id="feed-headline" name="headline" maxlength="120" value="{{ $viewer->user->public_headline }}"><!--/user-->
            <label for="feed-photo">{{ $t('Photo (optional)', 'ছবি (ঐচ্ছিক)') }}</label>
            <input class="field-control" id="feed-photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp">
            @if($viewer->user->public_photo_path)
                <label class="feed-check"><input type="checkbox" name="remove_photo" value="1"> {{ $t('Remove my public photo', 'আমার পাবলিক ছবি বাদ দিন') }}</label>
            @endif
            <p class="feed-error" data-error role="alert" hidden></p>
            <button class="btn btn-primary mt-5">{{ $t('Save', 'সেভ করুন') }}</button>
        </form>
    </dialog>
@endif
