<?php

namespace Modules\Publishing\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Publishing\Support\FeedViewer;
use Modules\Users\Models\User;

class FeedComment extends Model
{
    public const STATUSES = ['pending' => 'Awaiting moderation', 'approved' => 'Approved', 'rejected' => 'Rejected'];

    protected $fillable = ['feed_post_id', 'user_id', 'parent_id', 'name', 'body', 'status', 'visitor', 'edited_at', 'removed_at'];

    protected function casts(): array
    {
        return ['edited_at' => 'datetime', 'removed_at' => 'datetime'];
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(FeedPost::class, 'feed_post_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->where('status', 'approved')->oldest('id');
    }

    public function likes(): HasMany
    {
        return $this->hasMany(FeedCommentLike::class);
    }

    /** Approved, not removed, and not under a hidden comment. */
    public function scopeReadable(Builder $query): Builder
    {
        return $query->where('status', 'approved')->whereNull('removed_at')
            ->where(fn (Builder $q) => $q->whereNull('parent_id')
                ->orWhereIn('parent_id', self::query()->select('id')->where('status', 'approved')));
    }

    /** Loads the author, likes, this viewer's like, and the replies with the same. */
    public function scopeForViewer(Builder $query, FeedViewer $viewer): Builder
    {
        $extras = fn ($q) => $q->with('user')->withCount('likes')
            ->withExists(['likes as liked' => fn ($l) => $l->where('visitor', $viewer->key)]);

        return $extras($query)->with(['replies' => $extras]);
    }
}
