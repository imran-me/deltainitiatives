<?php

namespace Modules\Workspace\Services;

use Illuminate\Support\Collection;
use Modules\Users\Models\User;

/**
 * Mentions are stored as @[Name](user:ID) (picked from the autocomplete). Older plain
 * "@Full Name" text still resolves by name.
 */
class Mentions
{
    public const TOKEN = '/@\[([^\]]{1,120})\]\(user:(\d+)\)/u';

    /**
     * @param  Collection<int, User>  $candidates
     * @return Collection<int, User>
     */
    public static function resolve(string $body, Collection $candidates): Collection
    {
        preg_match_all(self::TOKEN, $body, $m);
        $ids = array_map('intval', $m[2]);

        return $candidates->filter(fn (User $u) => in_array($u->id, $ids, true) || (bool) preg_match(
            '/(?<![\w@])@'.preg_quote($u->name, '/').'(?![\p{L}\p{N}_])/iu',
            $body,
        ))->values();
    }

    /** Plain-text version for notification previews: "@[Name](user:3)" becomes "@Name". */
    public static function plain(?string $body): string
    {
        return (string) preg_replace(self::TOKEN, '@$1', (string) $body);
    }

    /** Escape the text and highlight mentions (stable tokens first, then legacy @Name). */
    public static function render(?string $body, Collection $candidates): string
    {
        $byId = $candidates->keyBy('id');
        $span = fn (string $name) => '<span class="rounded bg-river-50 px-1 font-medium text-river-800">@'.$name.'</span>';

        $html = (string) preg_replace_callback(self::TOKEN, function ($m) use ($byId, $span) {
            $user = $byId->get((int) $m[2]);

            return $user ? $span(e($user->name)) : '@'.$m[1];
        }, e((string) $body));

        foreach ($candidates->sortByDesc(fn (User $u) => mb_strlen($u->name)) as $user) {
            $html = preg_replace(
                '/(?<![\w@>])@'.preg_quote(e($user->name), '/').'(?![\p{L}\p{N}_])/iu',
                $span(e($user->name)),
                $html,
            );
        }

        return nl2br($html);
    }

    /** @return array<int, array{id: int, name: string}> for the autocomplete */
    public static function options(Collection $users, ?User $except = null): array
    {
        return $users->reject(fn (User $u) => $except && $u->is($except))
            ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name])->sortBy('name')->values()->all();
    }
}
