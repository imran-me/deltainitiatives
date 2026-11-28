<?php

namespace Modules\Workspace\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Users\Models\User;

class Meeting extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'reminded_at' => 'datetime', 'minutes_at' => 'datetime'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function invitees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'meeting_invitees')->withPivot(['rsvp', 'responded_at']);
    }

    public function agenda(): HasMany
    {
        return $this->hasMany(MeetingAgendaItem::class)->orderBy('position');
    }

    public function actions(): HasMany
    {
        return $this->hasMany(MeetingAction::class)->orderBy('id');
    }

    /** Invited, the organiser, or anyone allowed to manage meetings. */
    public function canView(User $user): bool
    {
        return $user->can('meetings.manage')
            || ($user->can('meetings.use') && ($this->created_by === $user->id || $this->invitees()->where('users.id', $user->id)->exists()));
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->can('meetings.manage')) {
            return $query;
        }

        return $query->where(fn ($q) => $q->where('created_by', $user->id)
            ->orWhereHas('invitees', fn ($i) => $i->where('users.id', $user->id)));
    }

    /** @return \Illuminate\Support\Collection<int, Document> */
    public function documents()
    {
        return Document::query()->whereIn('id', DocumentLink::query()->where('linkable_type', 'meeting')->where('linkable_id', $this->id)->pluck('document_id'))->get();
    }
}
