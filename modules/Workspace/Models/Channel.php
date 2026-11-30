<?php

namespace Modules\Workspace\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Users\Models\User;

class Channel extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'slug', 'type', 'audience', 'audience_role', 'dm_key', 'description', 'created_by'];

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'channel_members')->wherePivot('is_member', true)->withPivot('last_read_at')->withTimestamps();
    }

    /**
     * People who only looked into a chat already have a row here (is_member = false, read state only).
     * Turn those rows into memberships first: inserting a second row breaks the unique key.
     */
    public function claimReadRows(array $ids): void
    {
        \Illuminate\Support\Facades\DB::table('channel_members')->where('channel_id', $this->id)
            ->whereIn('user_id', $ids)->where('is_member', false)
            ->update(['is_member' => true, 'updated_at' => now()]);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /** The group space this chat belongs to, if any. */
    public function space(): HasOne
    {
        return $this->hasOne(Space::class);
    }

    public function isDirect(): bool
    {
        return $this->type === 'direct';
    }

    /** Who may read and write here: explicit members, plus the audience rule (all / one role). */
    public function canAccess(User $user): bool
    {
        if (! $user->is_active || ! $user->hasPermission('messages.use')) {
            return false;
        }

        if ($this->audience === 'all') {
            return true;
        }

        if ($this->audience === 'role' && $this->audience_role === $user->role) {
            return true;
        }

        return $this->members()->where('users.id', $user->id)->exists();
    }

    /** Channels this user can see (members + open + role audience). */
    public function scopeAccessibleTo(Builder $query, User $user): Builder
    {
        return $query->where(fn ($q) => $q
            ->where('audience', 'all')
            ->orWhere(fn ($w) => $w->where('audience', 'role')->where('audience_role', $user->role))
            ->orWhereHas('members', fn ($m) => $m->where('users.id', $user->id)->where('channel_members.is_member', true)));
    }

    /** For a direct channel: the other participant. */
    public function otherUser(User $me): ?User
    {
        return $this->members->firstWhere('id', '!=', $me->id);
    }

    public function titleFor(User $me): string
    {
        return $this->isDirect() ? ($this->otherUser($me)?->name ?? 'Direct message') : $this->name;
    }

    /** Receivers of a new message (everyone who can access it except the sender). */
    public function audienceUsers(): \Illuminate\Support\Collection
    {
        $memberIds = $this->members()->pluck('users.id')->flip();

        return User::query()->active()->get()->filter(fn (User $u) => $u->hasPermission('messages.use') && (
            $this->audience === 'all'
            || ($this->audience === 'role' && $this->audience_role === $u->role)
            || $memberIds->has($u->id)
        ));
    }

    public static function directBetween(User $a, User $b): self
    {
        $ids = [$a->id, $b->id];
        sort($ids);
        $key = implode('-', $ids);

        $channel = self::query()->firstOrCreate(['dm_key' => $key], [
            'name' => 'Direct', 'slug' => 'dm-'.$key, 'type' => 'direct', 'audience' => 'members', 'created_by' => $a->id,
        ]);

        $channel->members()->syncWithoutDetaching($ids);

        return $channel;
    }
}
