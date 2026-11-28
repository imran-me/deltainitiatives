<?php

namespace Modules\Workspace\Policies;

use Modules\Users\Models\User;
use Modules\Workspace\Models\Board;

/** Members only ever see boards they belong to (super admins pass via Gate::before). */
class BoardPolicy
{
    public function view(User $user, Board $board): bool
    {
        return $user->can('tasks.use') && $board->hasMember($user);
    }

    public function manage(User $user, Board $board): bool
    {
        return $user->can('tasks.manage') && $board->hasMember($user);
    }
}
