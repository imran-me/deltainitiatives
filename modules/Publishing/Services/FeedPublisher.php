<?php

namespace Modules\Publishing\Services;

use Illuminate\Support\Facades\Cache;
use Modules\Publishing\Models\FeedPost;
use Modules\Users\Models\User;
use Modules\Workspace\Services\Notifier;

/** Publishing and review of feed posts: the same rules for the public composer and the admin. */
class FeedPublisher
{
    public function __construct(protected Notifier $notifier) {}

    public function publish(FeedPost $post, User $by): void
    {
        $post->update([
            'status' => 'approved', 'is_published' => true, 'approved_by' => $by->id, 'approved_at' => now(),
            'published_at' => $post->published_at && $post->published_at->isFuture() ? $post->published_at : now(),
            'review_note' => null,
        ]);
        Cache::forget('feed.latest');
    }

    public function submit(FeedPost $post, User $by): void
    {
        $post->update(['status' => 'pending', 'submitted_at' => now(), 'review_note' => null]);
        audit('post.submitted', $post, 'Submitted a feed post for approval');

        $approvers = User::query()->active()->withPermission('posts.approve')->get();
        $this->notifier->sendMany($approvers, 'post', 'Post awaiting approval', $by->name.': '.($post->body ?: 'a photo or video'), route('admin.posts.queue'), $by);
    }
}
