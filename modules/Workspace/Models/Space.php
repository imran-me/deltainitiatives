<?php

namespace Modules\Workspace\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Users\Models\User;

/** A team space: members + one group chat + one task board, always in step. */
class Space extends Model
{
    public const COLORS = ['indigo' => '#4f46e5', 'blue' => '#2563eb', 'teal' => '#0d9488', 'green' => '#16a34a', 'amber' => '#d97706', 'pink' => '#db2777', 'slate' => '#475569'];

    protected $fillable = ['name', 'description', 'color', 'channel_id', 'board_id', 'created_by', 'archived_at'];

    protected function casts(): array
    {
        return ['archived_at' => 'datetime'];
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'space_members')->withPivot('is_lead')->withTimestamps()->orderBy('name');
    }

    public function channel(): BelongsTo
    {
        return $this->belongsTo(Channel::class);
    }

    public function board(): BelongsTo
    {
        return $this->belongsTo(Board::class);
    }

    public function scopeFor(Builder $q, User $user): Builder
    {
        return $q->whereNull('archived_at')->when(! $user->isSuperAdmin(), fn ($q) => $q->whereHas('members', fn ($m) => $m->where('users.id', $user->id)));
    }

    public function hex(): string
    {
        return self::COLORS[$this->color] ?? self::COLORS['indigo'];
    }

    public function hasMember(User $user): bool
    {
        return $this->members()->where('users.id', $user->id)->exists();
    }

    /** Create the space with its own chat and board. */
    public static function open(array $data, User $creator, array $memberIds): self
    {
        return DB::transaction(function () use ($data, $creator, $memberIds) {
            $board = Board::createWithDefaults(['name' => $data['name'], 'description' => $data['description'] ?? null], $creator);
            $channel = Channel::query()->create([
                'name' => $data['name'], 'description' => $data['description'] ?? null,
                'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(5)),
                'type' => 'channel', 'audience' => 'members', 'created_by' => $creator->id,
            ]);
            $space = self::query()->create([
                'name' => $data['name'], 'description' => $data['description'] ?? null, 'color' => $data['color'] ?? 'indigo',
                'channel_id' => $channel->id, 'board_id' => $board->id, 'created_by' => $creator->id,
            ]);
            $space->members()->attach($creator->id, ['is_lead' => true]);
            $space->syncMembers(array_unique(array_merge([$creator->id], $memberIds)));

            return $space;
        });
    }

    /** One member list drives the space, its chat and its board. */
    public function syncMembers(array $ids): void
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));

        // All or nothing: never in the space but missing from its chat or board.
        DB::transaction(function () use ($ids) {
            $leads = $this->members()->wherePivot('is_lead', true)->pluck('users.id')->all();
            $this->members()->sync(collect($ids)->mapWithKeys(fn ($id) => [$id => ['is_lead' => in_array($id, $leads, true)]])->all());
            $this->channel?->claimReadRows($ids);
            $this->channel?->members()->sync($ids);
            $this->board?->members()->sync($ids);
        });
    }
}
