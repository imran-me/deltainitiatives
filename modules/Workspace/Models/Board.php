<?php

namespace Modules\Workspace\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Users\Models\User;

class Board extends Model
{
    public const DEFAULT_COLUMNS = ['To do', 'In progress', 'Review', 'Done'];

    protected $fillable = ['name', 'description', 'created_by', 'archived_at'];

    protected function casts(): array
    {
        return ['archived_at' => 'datetime'];
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'board_members')->withTimestamps();
    }

    public function columns(): HasMany
    {
        return $this->hasMany(BoardColumn::class)->orderBy('position');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function hasMember(User $user): bool
    {
        return $this->members()->whereKey($user->id)->exists();
    }

    /** Create a board with the default columns and the creator as first member. */
    public static function createWithDefaults(array $attributes, User $creator): self
    {
        $board = self::query()->create($attributes + ['created_by' => $creator->id]);

        foreach (self::DEFAULT_COLUMNS as $i => $name) {
            $board->columns()->create(['name' => $name, 'position' => $i, 'is_done' => $name === 'Done']);
        }

        $board->members()->attach($creator->id);

        return $board;
    }
}
