<?php

namespace Modules\Workspace\Policies;

use Modules\Users\Models\User;
use Modules\Workspace\Models\Channel;

class ChannelPolicy
{
    public function view(User $user, Channel $channel): bool
    {
        return $channel->canAccess($user);
    }

    /** Add people: only to group channels, by their creator or any current member. */
    public function addMembers(User $user, Channel $channel): bool
    {
        if ($channel->space) {
            return $this->manage($user, $channel);
        }

        return ! $channel->isDirect() && $channel->audience === 'members' && $channel->canAccess($user);
    }

    /** Rename and remove people: the creator or a Super Admin; for a space's chat, the same people who manage the space. */
    public function manage(User $user, Channel $channel): bool
    {
        if ($channel->isDirect() || $channel->audience !== 'members' || ! $channel->canAccess($user)) {
            return false;
        }

        if ($user->isSuperAdmin() || ($channel->created_by && (int) $channel->created_by === $user->id)) {
            return true;
        }

        return $channel->space && ($user->can('tasks.manage')
            || $channel->space->members()->where('users.id', $user->id)->wherePivot('is_lead', true)->exists());
    }

    /** A space's chat can't be deleted on its own: it belongs to the space. */
    public function delete(User $user, Channel $channel): bool
    {
        return ! $channel->space && $this->manage($user, $channel);
    }

    public function leave(User $user, Channel $channel): bool
    {
        return ! $channel->isDirect() && $channel->audience === 'members' && ! $channel->space && $channel->canAccess($user);
    }
}
