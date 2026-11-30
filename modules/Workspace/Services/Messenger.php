<?php

namespace Modules\Workspace\Services;

use Illuminate\Support\Collection;
use Modules\Users\Models\User;
use Modules\Workspace\Models\Channel;
use Modules\Workspace\Models\Message;

class Messenger
{
    /** @return Collection<int, Channel> channels the user can see, with members loaded */
    public static function channelsFor(User $user): Collection
    {
        if (! $user->hasPermission('messages.use') && ! $user->isSuperAdmin()) {
            return collect();
        }

        return Channel::query()->accessibleTo($user)->with('members')->orderBy('type')->orderBy('name')->get();
    }

    /** @return array<int, int> channel id => unread messages from other people */
    public static function unreadByChannel(User $user): array
    {
        $channels = self::channelsFor($user);
        $reads = \DB::table('channel_members')->where('user_id', $user->id)->pluck('last_read_at', 'channel_id');
        $result = [];

        foreach ($channels as $channel) {
            $since = $reads[$channel->id] ?? null;
            $count = Message::query()->where('channel_id', $channel->id)->where('user_id', '!=', $user->id)
                ->when($since, fn ($q) => $q->where('created_at', '>', $since))->count();

            if ($count > 0) {
                $result[$channel->id] = $count;
            }
        }

        return $result;
    }

    /**
     * When everyone else in the chat last read it, for "Seen".
     *
     * @return Collection<int, array{id: int, name: string, at: int}>
     */
    public static function reads(Channel $channel, Collection $audience, User $viewer): Collection
    {
        $rows = \DB::table('channel_members')->where('channel_id', $channel->id)->whereNotNull('last_read_at')->pluck('last_read_at', 'user_id');

        return $audience->reject(fn (User $u) => $u->is($viewer))->filter(fn (User $u) => isset($rows[$u->id]))
            ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name, 'at' => \Illuminate\Support\Carbon::parse($rows[$u->id])->getTimestamp()])
            ->values();
    }

    public static function unreadTotal(User $user): int
    {
        return array_sum(self::unreadByChannel($user));
    }

    public static function markRead(Channel $channel, User $user): void
    {
        $row = \DB::table('channel_members')->where('channel_id', $channel->id)->where('user_id', $user->id);

        $row->exists()
            ? $row->update(['last_read_at' => now(), 'updated_at' => now()])
            : \DB::table('channel_members')->insert(['channel_id' => $channel->id, 'user_id' => $user->id, 'is_member' => false,
                'last_read_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
    }
}
