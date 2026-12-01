{{-- One comment with its replies. $comment, $post, $viewer. People's own words sit between user markers (see TextOverrides). --}}
@php
    $bn = app()->getLocale() === 'bn';
    $t = fn ($en, $b) => $bn ? $b : $en;
    $q = $bn ? ['lang' => 'bn'] : [];
    $removed = (bool) $comment->removed_at;
    $name = $comment->user?->name ?? $comment->name;
    $isReply = (bool) $comment->parent_id;
    $isAuthor = $post->as_member && $comment->user_id && (int) $comment->user_id === (int) $post->submitted_by;
@endphp
<li @class(['feed-comment', 'is-reply' => $isReply]) id="comment-{{ $comment->id }}" data-comment="{{ $comment->id }}">
    @if($removed)
        <span class="feed-av is-empty" aria-hidden="true"></span>
    @else
        @include('publishing::feed.avatar', ['person' => $comment->user, 'name' => $name])
    @endif
    <div class="feed-comment-main">
        <div class="feed-bubble">
            @if($removed)
                <p class="feed-removed">{{ $t('This comment was removed.', 'মন্তব্যটি সরানো হয়েছে।') }}</p>
            @else
                <p class="feed-who"><b><!--user-->{{ $name }}<!--/user--></b>
                    @if($isAuthor)<span class="feed-badge">{{ $t('Author', 'লেখক') }}</span>@elseif(! $comment->user_id)<span class="feed-badge is-quiet">{{ $t('Guest', 'অতিথি') }}</span>@endif
                </p>
                @if($comment->user?->public_headline)<p class="feed-headline"><!--user-->{{ $comment->user->public_headline }}<!--/user--></p>@endif
                <div class="feed-words" data-body><!--user-->{{ \Modules\Publishing\Models\FeedPost::rich($comment->body) }}<!--/user--></div>
            @endif
        </div>
        @unless($removed)
            <div class="feed-acts">
                <time datetime="{{ $comment->created_at->toIso8601String() }}"><!--user-->{{ bn_digits($comment->created_at->diffForHumans(short: ! $bn)) }}<!--/user--></time>
                @if($comment->edited_at)<span>{{ $t('edited', 'সম্পাদিত') }}</span>@endif
                <button type="button" data-like="{{ route('feed.comments.like', [$comment] + $q) }}" aria-pressed="{{ $comment->liked ? 'true' : 'false' }}">{{ $t('Like', 'পছন্দ') }} <b data-likes>{{ $comment->likes_count ?: '' }}</b></button>
                @if($viewer->user)<button type="button" data-reply data-name="{{ $isReply ? $name : '' }}">{{ $t('Reply', 'উত্তর') }}</button>@endif
                @if($viewer->owns($comment))<button type="button" data-edit="{{ route('feed.comments.update', [$comment] + $q) }}">{{ $t('Edit', 'সম্পাদনা') }}</button>@endif
                @if($viewer->owns($comment) || $viewer->canModerate())<button type="button" data-remove="{{ route('feed.comments.destroy', [$comment] + $q) }}">{{ $t('Remove', 'সরান') }}</button>@endif
            </div>
        @endunless
        @unless($isReply)
            <ul class="feed-replies" role="list" data-replies>
                @foreach($comment->replies as $reply)
                    @include('publishing::feed.comment', ['comment' => $reply])
                @endforeach
            </ul>
        @endunless
    </div>
</li>
