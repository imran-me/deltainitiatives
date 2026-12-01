<?php

namespace Modules\Publishing\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** A photo or video on a feed post. Kept on the private disk; see FeedMediaController. */
class FeedMedia extends Model
{
    protected $table = 'feed_media';

    protected $fillable = ['feed_post_id', 'type', 'path', 'mime', 'width', 'height', 'sort_order'];

    protected static function booted(): void
    {
        static::deleted(fn (self $media) => Storage::disk('local')->delete($media->path));
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(FeedPost::class, 'feed_post_id');
    }

    public function url(): string
    {
        return route('feed.media', $this);
    }
}
