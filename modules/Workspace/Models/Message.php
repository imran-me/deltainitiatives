<?php

namespace Modules\Workspace\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Users\Models\User;

class Message extends Model
{
    use SoftDeletes;

    protected $fillable = ['channel_id', 'user_id', 'body', 'attachment_path', 'attachment_name', 'attachment_size', 'edited_at'];

    protected function casts(): array
    {
        return ['edited_at' => 'datetime'];
    }

    public function channel(): BelongsTo
    {
        return $this->belongsTo(Channel::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** JSON shape used by the polling endpoint. */
    public function toPayload(User $viewer, ?\Illuminate\Support\Collection $mentionable = null): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'author' => $this->user?->name,
            'initials' => initials((string) $this->user?->name),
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
