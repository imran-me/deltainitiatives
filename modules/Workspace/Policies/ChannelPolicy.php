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
        return ! $channel->isDirect() && $channel->audience === 'members' && $channel->canAccess($user);
    }
}
