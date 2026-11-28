<?php

namespace Modules\Workspace\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Users\Models\User;

class Document extends Model
{
    public const VISIBILITY = ['everyone' => 'Everyone with document access', 'board' => 'Board of Directors only', 'users' => 'Chosen people'];

    protected $guarded = [];

    public function folder(): BelongsTo
    {
        return $this->belongsTo(DocFolder::class, 'folder_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(DocumentVersion::class)->orderByDesc('version');
    }

    public function viewers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'document_viewers');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function canView(User $user): bool
    {
        if (! $user->can('documents.use')) {
            return false;
        }

        return match (true) {
            $user->isSuperAdmin(), $this->created_by === $user->id => true,
            $this->visibility === 'everyone' => true,
            $this->visibility === 'board' => $user->role === 'board_director',
            default => $this->viewers()->where('users.id', $user->id)->exists(),
        };
    }

    public function canEdit(User $user): bool
    {
        return $this->created_by === $user->id || $user->can('documents.manage');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (! $user->can('documents.use')) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isSuperAdmin()) {
            return $query;
        }

        return $query->where(fn ($q) => $q->where('created_by', $user->id)
            ->orWhere('visibility', 'everyone')
            ->when($user->role === 'board_director', fn ($w) => $w->orWhere('visibility', 'board'))
            ->orWhere(fn ($w) => $w->where('visibility', 'users')->whereHas('viewers', fn ($v) => $v->where('users.id', $user->id))));
    }

    public function latestVersion(): ?DocumentVersion
    {
        return $this->versions()->first();
    }
}
