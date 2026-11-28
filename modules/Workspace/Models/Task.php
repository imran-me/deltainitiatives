<?php

namespace Modules\Workspace\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Users\Models\User;

class Task extends Model
{
    public const PRIORITIES = ['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'];

    protected $fillable = ['board_id', 'column_id', 'title', 'description', 'notes', 'priority', 'due_date', 'labels', 'position', 'created_by', 'completed_at', 'due_reminded_on', 'overdue_reminded_on'];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'labels' => 'array', 'completed_at' => 'datetime', 'due_reminded_on' => 'date', 'overdue_reminded_on' => 'date'];
    }

    public function board(): BelongsTo
    {
        return $this->belongsTo(Board::class);
    }

    public function column(): BelongsTo
    {
        return $this->belongsTo(BoardColumn::class, 'column_id');
    }

    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'task_assignees');
    }

    public function checklist(): HasMany
    {
        return $this->hasMany(TaskChecklistItem::class)->orderBy('position')->orderBy('id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TaskComment::class)->oldest();
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TaskAttachment::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(TaskActivity::class)->latest('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isOverdue(): bool
    {
        return $this->due_date && ! $this->completed_at && $this->due_date->isPast() && ! $this->due_date->isToday();
    }

    public function log(?User $user, string $description): void
    {
        $this->activities()->create(['user_id' => $user?->id, 'description' => $description, 'created_at' => now()]);
    }
}
