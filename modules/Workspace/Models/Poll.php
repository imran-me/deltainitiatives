<?php

namespace Modules\Workspace\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Users\Models\User;

class Poll extends Model
{
    public const RESOLUTION_OPTIONS = ['Yes', 'No', 'Abstain'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['options' => 'array', 'result' => 'array', 'deadline_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    public function voters(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'poll_voters');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(PollVote::class);
    }

    public function isClosed(): bool
    {
        return (bool) $this->closed_at;
    }

    public function isOpen(): bool
    {
        return ! $this->closed_at && $this->deadline_at->isFuture();
    }

    /** People who may vote: the chosen role or the chosen individuals, who also hold the voting permission. */
    public function eligibleUsers(): \Illuminate\Support\Collection
    {
        $users = $this->audience === 'role'
            ? User::query()->active()->where('role', $this->audience_role)->get()
            : $this->voters()->where('is_active', true)->get();

        return $users->filter(fn (User $u) => $u->hasPermission('polls.vote'))->values();
    }

    public function isEligible(User $user): bool
    {
        return $user->is_active && $user->hasPermission('polls.vote')
            && ($this->audience === 'role' ? $user->role === $this->audience_role : $this->voters()->where('users.id', $user->id)->exists());
    }

    public function canView(User $user): bool
    {
        return $user->can('polls.manage') || $this->isEligible($user);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->can('polls.manage')) {
            return $query;
        }

        return $query->where(fn ($q) => $q
            ->where(fn ($w) => $w->where('audience', 'role')->where('audience_role', $user->role))
            ->orWhereHas('voters', fn ($v) => $v->where('users.id', $user->id)));
    }

    /**
     * Lock the result (once). Called at the deadline by the scheduler, on page views, or when closed early.
     * Posts the outcome to the Co-founders channel.
     */
    public function finalize(bool $early = false): bool
    {
        if ($this->closed_at || (! $early && $this->deadline_at->isFuture())) {
            return false;
        }

        $counts = array_fill_keys($this->options, 0);
        foreach ($this->votes()->get() as $vote) {
            if (isset($counts[$vote->choice])) {
                $counts[$vote->choice]++;
            }
        }

        $total = array_sum($counts);
        $quorumMet = $total >= $this->quorum;
        arsort($counts);
        $top = array_key_first($counts);

        if (! $quorumMet) {
            $outcome = 'No quorum';
        } elseif ($this->type === 'resolution') {
            $outcome = ($counts['Yes'] ?? 0) > ($counts['No'] ?? 0) ? 'Passed' : 'Not passed';
        } else {
            $tied = $total > 0 && count(array_filter($counts, fn ($c) => $c === $counts[$top])) > 1;
            $outcome = $total === 0 ? 'No votes' : ($tied ? 'Tie' : "Winner: {$top}");
        }

        $this->forceFill([
            'closed_at' => now(),
            'result' => ['counts' => $counts, 'total' => $total, 'eligible' => $this->eligibleUsers()->count(), 'quorum' => $this->quorum, 'quorum_met' => $quorumMet, 'outcome' => $outcome],
        ])->save();

        $this->postToBoardChannel();

        return true;
    }

    protected function postToBoardChannel(): void
    {
        $board = Channel::query()->where('slug', 'board')->first();

        if (! $board || ! $this->created_by) {
            return;
        }

        $r = $this->result;
        $lines = collect($r['counts'])->map(fn ($c, $o) => "{$o}: {$c}")->implode(', ');

        Message::query()->create([
            'channel_id' => $board->id, 'user_id' => $this->created_by,
            'body' => ucfirst($this->type)." closed: {$this->title}\nResult: {$r['outcome']} ({$lines}; {$r['total']} of {$r['eligible']} voted, quorum {$r['quorum']} ".($r['quorum_met'] ? 'met' : 'not met').').',
        ]);
    }
}
