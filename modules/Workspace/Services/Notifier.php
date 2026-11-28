<?php

namespace Modules\Workspace\Services;

use Illuminate\Support\Str;
use Modules\Users\Models\User;
use Modules\Workspace\Jobs\SendWebPush;
use Modules\Workspace\Notifications\WorkspaceNotification;

/**
 * One call = bell notification + (when the user allows it) a device push.
 * Kinds: dm, message, mention, task, post. Posts never push.
 */
class Notifier
{
    /** kind => users column that mutes the push */
    public const MUTE_COLUMN = ['dm' => 'push_dms', 'message' => 'push_dms', 'mention' => 'push_mentions', 'task' => 'push_tasks', 'meeting' => 'push_tasks', 'poll' => 'push_tasks'];

    public function send(User $to, string $kind, string $title, string $body, string $url): void
    {
        if (! $to->is_active) {
            return;
        }

        $body = Str::limit(trim(preg_replace('/\s+/', ' ', $body)), 140);
        $to->notify(new WorkspaceNotification($kind, $title, $body, $url));

        $column = self::MUTE_COLUMN[$kind] ?? null;

        if ($column && $to->{$column}) {
            SendWebPush::dispatch($to->id, ['title' => $title, 'body' => $body, 'url' => $url, 'tag' => $kind.'-'.md5($url)]);
        }
    }

    /**
     * Notify each user once; users in $skip (already told another way) are left out.
     *
     * @param  iterable<User>  $users
     */
    public function sendMany(iterable $users, string $kind, string $title, string $body, string $url, ?User $except = null): void
    {
        foreach ($users as $user) {
            if ($except && $user->is($except)) {
                continue;
            }
            $this->send($user, $kind, $title, $body, $url);
        }
    }
}
