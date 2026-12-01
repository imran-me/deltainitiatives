<?php

namespace Modules\Publishing\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\HtmlString;
use Modules\Publishing\Support\FeedViewer;
use Modules\Users\Models\User;
use Modules\Core\Concerns\HasDemoFlag;

class FeedPost extends Model
{
    use HasDemoFlag;

    public const REACTIONS = ['like' => 'Like', 'insightful' => 'Insightful', 'support' => 'Support'];

    protected $fillable = ['body', 'image_key', 'image_path', 'link_url', 'link_title', 'published_at', 'is_published', 'is_demo',
        'status', 'as_member', 'submitted_by', 'approved_by', 'approved_at', 'submitted_at', 'review_note'];

    public const STATUSES = ['draft' => 'Draft', 'pending' => 'Awaiting approval', 'approved' => 'Approved', 'rejected' => 'Rejected'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'is_published' => 'boolean', 'as_member' => 'boolean', 'approved_at' => 'datetime', 'submitted_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        // One by one, so each photo or video file is removed too.
        static::deleting(fn (self $post) => $post->media()->get()->each->delete());
    }

    public function media(): HasMany
    {
        return $this->hasMany(FeedMedia::class)->orderBy('sort_order')->orderBy('id');
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(FeedReaction::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(FeedComment::class);
    }

    public function approvedComments(): HasMany
    {
        return $this->hasMany(FeedComment::class)->where('status', 'approved')->oldest();
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** Approved, published and not scheduled in the future. Unapproved posts never reach the public site. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('status', 'approved')
            ->where('is_published', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /** The same rule as scopeVisible(), for one post. */
    public function isPublic(): bool
    {
        return $this->status === 'approved' && $this->is_published && $this->published_at !== null && $this->published_at->lte(now());
    }

    /** Top-level comments with their replies. "top" puts the most liked first. */
    public function threads(FeedViewer $viewer, string $sort = 'top'): HasMany
    {
        return $this->hasMany(FeedComment::class)->whereNull('parent_id')->where('status', 'approved')
            ->forViewer($viewer)
            ->when($sort === 'top', fn ($q) => $q->orderByDesc('likes_count'))
            ->orderByDesc('id');
    }

    /** People's text, escaped first, then with https links made clickable. */
    public static function rich(?string $text): HtmlString
    {
        return new HtmlString((string) preg_replace_callback(
            '~https?://(?:(?!&quot;|&\#039;|&lt;|&gt;)[^\s<])+~iu',
            function ($m) {
                $url = rtrim($m[0], '.,;:!?)');

                return '<a class="link" href="'.$url.'" target="_blank" rel="nofollow ugc noopener noreferrer">'.$url.'</a>'.substr($m[0], strlen($url));
            },
            e($text)
        ));
    }

    /** Comments and replies people can read. */
    public function commentCount(): int
    {
        return $this->comments()->readable()->count();
    }

    /** @return array<string, int> */
    public function reactionCounts(): array
    {
        $counts = $this->reactions()->selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type');

        return collect(self::REACTIONS)->mapWithKeys(fn ($label, $type) => [$type => (int) ($counts[$type] ?? 0)])->all();
    }
}
