<?php

namespace Modules\Workspace\Services;

use Illuminate\Support\Collection;
use Modules\Users\Models\User;

class Mentions
{
    /**
     * Users from $candidates whose full name appears as "@Name" in the text.
     *
     * @param  Collection<int, User>  $candidates
     * @return Collection<int, User>
     */
    public static function resolve(string $body, Collection $candidates): Collection
    {
        return $candidates->filter(fn (User $u) => (bool) preg_match(
            '/(?<![\w@])@'.preg_quote($u->name, '/').'(?![\p{L}\p{N}_])/iu',
            $body,
        ))->values();
    }

    /** Escape the text and highlight resolved @mentions. */
    public static function render(string $body, Collection $candidates): string
    {
        $html = e($body);

        foreach ($candidates->sortByDesc(fn (User $u) => mb_strlen($u->name)) as $user) {
            $html = preg_replace(
                '/(?<![\w@])@'.preg_quote(e($user->name), '/').'(?![\p{L}\p{N}_])/iu',
                '<span class="rounded bg-river-50 px-1 font-medium text-river-800">@'.e($user->name).'</span>',
                $html,
            );
        }

        return nl2br($html);
    }
}
