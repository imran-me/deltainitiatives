<?php

namespace Modules\Publishing\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Users\Models\User;
use Modules\Core\Concerns\HasDemoFlag;

class FeedPost extends Model
{
    use HasDemoFlag;

    public const REACTIONS = ['like' => 'Like', 'insightful' => 'Insightful', 'support' => 'Support'];

    protected $fillable = ['body', 'image_key', 'image_path', 'link_url', 'link_title', 'published_at', 'is_published', 'is_demo',
        'status', 'submitted_by', 'approved_by', 'approved_at', 'submitted_at', 'review_note'];

    public const STATUSES = ['draft' => 'Draft', 'pending' => 'Awaiting approval', 'approved' => 'Approved', 'rejected' => 'Rejected'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'is_published' => 'boolean', 'approved_at' => 'datetime', 'submitted_at' => 'datetime'];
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

    /** @return array<string, int> */
    public function reactionCounts(): array
    {
        $counts = $this->reactions()->selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type');

        return collect(self::REACTIONS)->mapWithKeys(fn ($label, $type) => [$type => (int) ($counts[$type] ?? 0)])->all();
    }
}
