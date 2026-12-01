<?php

namespace Modules\Publishing\Support;

use Illuminate\Http\Request;
use Modules\Publishing\Models\FeedComment;
use Modules\Publishing\Models\FeedPost;
use Modules\Users\Models\User;

/** Who is looking at the public feed, and what they may do there. */
class FeedViewer
{
    public function __construct(public readonly ?User $user, public readonly string $key) {}

    public static function from(Request $request): self
    {
        $user = $request->user();

        // The admin area signs these accounts out; on the public feed they are simply visitors.
        if ($user && (! $user->is_active || $user->must_change_password || in_array($user->getAttributes()['approval_status'] ?? null, ['pending', 'rejected'], true))) {
            $user = null;
        }

        // Non-reversible. The same person on two devices counts once when signed in.
        $key = $user
            ? hash('sha256', 'user|'.$user->id.'|'.config('app.key'))
            : hash('sha256', $request->ip().'|'.substr((string) $request->userAgent(), 0, 200).'|'.config('app.key'));

        return new self($user, $key);
    }

    public function canPost(): bool
    {
        return (bool) $this->user?->hasPermission('posts.create');
    }

    /** Publishes without review, may post as Delta Initiatives, and may hide posts and comments. */
    public function canModerate(): bool
    {
        return (bool) $this->user?->hasPermission('posts.approve');
    }

    public function owns(FeedPost|FeedComment $item): bool
    {
        $owner = $item instanceof FeedPost ? ($item->as_member ? $item->submitted_by : null) : $item->user_id;

        return $this->user !== null && $owner !== null && (int) $owner === (int) $this->user->id;
    }
}
