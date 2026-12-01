<?php

namespace Modules\Users\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * An admin-panel account (team member, reviewer, editor…).
 * Public visitors never have accounts.
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'role', 'title', 'is_active', 'must_change_password',
        'phone', 'approval_status', 'requested_role', 'request_note', 'reviewed_by', 'reviewed_at', 'review_note',
    ];

    /** Roles a person may ask for on the public "Request access" form. */
    public const REQUESTABLE_ROLES = ['feed_member', 'member', 'board_director', 'editor', 'reviewer', 'community'];

    public function reviewer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(self::class, 'reviewed_by');
    }

    public function isOnline(): bool
    {
        return (bool) $this->last_seen_at?->gt(now()->subMinutes(5));
    }

    public function presenceLabel(): string
    {
        return $this->isOnline() ? 'Active now' : ($this->last_seen_at ? 'Active '.$this->last_seen_at->diffForHumans() : $this->roleLabel());
    }

    /** Private photo (signed-in people only). The version changes with the file, so browsers can cache it. */
    public function photoUrl(): ?string
    {
        return $this->photo_path && \Illuminate\Support\Facades\Route::has('admin.directory.photo')
            ? route('admin.directory.photo', ['user' => $this->id, 'v' => substr(md5($this->photo_path), 0, 8)])
            : null;
    }

    /** The photo this person chose for the public feed. Never the private staff photo. */
    public function publicPhotoUrl(): ?string
    {
        return $this->public_photo_path && \Illuminate\Support\Facades\Route::has('feed.photo')
            ? route('feed.photo', ['user' => $this->id, 'v' => substr(md5($this->public_photo_path), 0, 8)])
            : null;
    }

    /** Where this person goes after signing in. Feed Members have no dashboard. */
    public function homeUrl(): string
    {
        return match (true) {
            $this->hasPermission('dashboard.view') => route('admin.dashboard'),
            (bool) $this->must_change_password => route('admin.profile.edit'),
            default => route('feed.index'),
        };
    }

    public function isPending(): bool
    {
        return $this->approval_status === 'pending';
    }

    /** Can $approver approve / assign this role? (protected roles need a Super Admin) */
    public static function canAssign(User $approver, string $role): bool
    {
        return $approver->isSuperAdmin()
            || ($approver->hasPermission('users.manage') && ! in_array($role, config('users.protected_roles', []), true));
    }

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'push_dms' => 'boolean',
            'push_mentions' => 'boolean',
            'push_tasks' => 'boolean',
            'digest_email' => 'boolean',
        ];
    }

    protected static function newFactory(): UserFactory
    {
        return UserFactory::new();
    }

    /** @return array<int, string> */
    public function permissions(): array
    {
        return config("users.roles.{$this->role}.permissions", []);
    }

    public function hasPermission(string $permission): bool
    {
        $granted = $this->permissions();

        return in_array('*', $granted, true) || in_array($permission, $granted, true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function roleLabel(): string
    {
        return config("users.roles.{$this->role}.label", ucfirst((string) $this->role));
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Users whose role grants the given permission. */
    public function scopeWithPermission(Builder $query, string $permission): Builder
    {
        $roles = collect(config('users.roles'))
            ->filter(fn ($role) => in_array('*', $role['permissions'], true) || in_array($permission, $role['permissions'], true))
            ->keys()
            ->all();

        return $query->whereIn('role', $roles);
    }

    /** @return array<string, string> */
    public static function roleOptions(): array
    {
        return collect(config('users.roles'))->map(fn ($r) => $r['label'])->all();
    }
}
