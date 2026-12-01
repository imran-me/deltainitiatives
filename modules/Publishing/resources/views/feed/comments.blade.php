{{-- Fragment: one page of comment threads, and where the next page is. --}}
<ul data-fragment data-next="{{ $comments->hasMorePages() ? $comments->nextPageUrl() : '' }}">
    @foreach($comments as $comment)
        @include('publishing::feed.comment')
    @endforeach
</ul>
