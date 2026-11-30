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

    /** @return array<int, int> channel id => unread messages from other people (one query for every chat) */
    public static function unreadByChannel(User $user, ?Collection $channels = null): array
    {
        $ids = ($channels ?? self::channelsFor($user))->pluck('id');

        if ($ids->isEmpty()) {
            return [];
        }

        return \DB::table('messages as m')
            ->leftJoin('channel_members as r', fn ($j) => $j->on('r.channel_id', '=', 'm.channel_id')->where('r.user_id', $user->id))
            ->whereIn('m.channel_id', $ids)->whereNull('m.deleted_at')->where('m.user_id', '!=', $user->id)
            ->where(fn ($w) => $w
                ->where(fn ($q) => $q->whereNotNull('r.last_read_id')->whereColumn('m.id', '>', 'r.last_read_id'))
                ->orWhere(fn ($q) => $q->whereNull('r.last_read_id')
                    ->where(fn ($o) => $o->whereNull('r.last_read_at')->orWhereColumn('m.created_at', '>', 'r.last_read_at'))))
            ->groupBy('m.channel_id')->selectRaw('m.channel_id, count(*) as total')
            ->pluck('total', 'channel_id')->map(fn ($n) => (int) $n)->all();
    }

    /**
     * How far everyone else in the chat has read, for "Seen".
     *
     * @return Collection<int, array{id: int, name: string, upto: int}>
     */
    public static function reads(Channel $channel, Collection $audience, User $viewer): Collection
    {
        $rows = \DB::table('channel_members')->where('channel_id', $channel->id)->whereNotNull('last_read_id')->pluck('last_read_id', 'user_id');

        return $audience->reject(fn (User $u) => $u->is($viewer))->filter(fn (User $u) => isset($rows[$u->id]))
            ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name, 'upto' => (int) $rows[$u->id]])->values();
    }

    public static function unreadTotal(User $user): int
    {
        return array_sum(self::unreadByChannel($user));
    }

    public static function markRead(Channel $channel, User $user, ?int $upto = null): void
    {
        $now = now();
        $upto = $upto ?? (int) Message::withTrashed()->where('channel_id', $channel->id)->max('id');

        // insertOrIgnore: two tabs can open the same chat at the same moment.
        \DB::table('channel_members')->insertOrIgnore(['channel_id' => $channel->id, 'user_id' => $user->id,
            'is_member' => false, 'created_at' => $now, 'updated_at' => $now]);
        \DB::table('channel_members')->where('channel_id', $channel->id)->where('user_id', $user->id)
            ->update(['last_read_at' => $now, 'updated_at' => $now]);
        // Never move the read position backwards.
        \DB::table('channel_members')->where('channel_id', $channel->id)->where('user_id', $user->id)
            ->where(fn ($q) => $q->whereNull('last_read_id')->orWhere('last_read_id', '<', $upto))->update(['last_read_id' => $upto]);
    }
}
