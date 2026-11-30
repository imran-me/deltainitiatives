<?php

namespace Modules\Workspace\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Users\Models\User;

class Message extends Model
{
    use SoftDeletes;

    /** Stored as keys, shown as emoji. */
    public const REACTIONS = ['like' => '👍', 'love' => '❤️', 'haha' => '😂', 'wow' => '😮', 'sad' => '😢', 'pray' => '🤲'];

    protected $fillable = ['channel_id', 'user_id', 'body', 'attachment_path', 'attachment_name', 'attachment_size', 'edited_at',
        'reply_to_id', 'is_forwarded', 'pinned_at', 'pinned_by'];

    protected function casts(): array
    {
        return ['edited_at' => 'datetime', 'pinned_at' => 'datetime', 'is_forwarded' => 'boolean'];
    }

    public function channel(): BelongsTo
    {
        return $this->belongsTo(Channel::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(MessageReaction::class);
    }

    /** The quoted message; keeps showing that it existed after it was deleted. */
    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reply_to_id')->withTrashed();
    }

    /** One line of plain text for quotes, pins and previews. */
    public function snippet(int $length = 90): string
    {
        if ($this->trashed()) {
            return 'Message deleted';
        }
        $text = trim((string) preg_replace('/\s+/u', ' ', \Modules\Workspace\Services\Mentions::plain($this->body)));

        return \Illuminate\Support\Str::limit($text !== '' ? $text : '📎 '.$this->attachment_name, $length);
    }

    /** JSON shape used by the polling endpoint. */
    public function toPayload(User $viewer, ?\Illuminate\Support\Collection $mentionable = null): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'author' => $this->user?->name,
            'initials' => initials((string) $this->user?->name),
            'photo' => $this->user?->photoUrl(),
            'forwarded' => (bool) $this->is_forwarded,
            'pinned' => (bool) $this->pinned_at,
            'reply' => $this->replyTo ? ['id' => $this->replyTo->id, 'author' => $this->replyTo->user?->name, 'text' => $this->replyTo->snippet()] : null,
            'reactions' => $this->reactions->groupBy('reaction')->map(fn ($set, $key) => [
                'key' => $key, 'emoji' => self::REACTIONS[$key] ?? '👍', 'count' => $set->count(),
                'mine' => $set->contains('user_id', $viewer->id), 'names' => $set->map(fn ($r) => $r->user?->name)->filter()->values(),
            ])->values(),
            'mine' => $this->user_id === $viewer->id,
            'body' => $this->body,
            'html' => (string) \Modules\Workspace\Services\Mentions::render($this->body, $mentionable ?? collect()),
            'edited' => (bool) $this->edited_at,
            'attachment' => $this->attachment_path ? [
                'name' => $this->attachment_name,
                'size' => $this->attachment_size,
                'url' => route('admin.messages.attachment', $this),
                'image' => (bool) preg_match('/\.(png|jpe?g|webp)$/i', (string) $this->attachment_name),
            ] : null,
            'time' => dhaka_time($this->created_at),
            'clock' => $this->created_at?->timezone('Asia/Dhaka')->format('g:i a'),
            'day' => $this->created_at?->timezone('Asia/Dhaka')->isToday() ? 'Today'
                : ($this->created_at?->timezone('Asia/Dhaka')->isYesterday() ? 'Yesterday' : $this->created_at?->timezone('Asia/Dhaka')->format('D, j M Y')),
            'ts' => $this->created_at?->getTimestamp(),
        ];
    }
}
