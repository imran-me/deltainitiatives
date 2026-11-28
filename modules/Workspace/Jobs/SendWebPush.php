<?php

namespace Modules\Workspace\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\Workspace\Models\PushSubscription;
use Modules\Workspace\Services\PushSender;

/**
 * Pushes one message to every device a user has enabled. Queued where a worker exists
 * (production: QUEUE_CONNECTION=database + the scheduled queue:work); with the "sync"
 * connection it simply runs inline.
 */
class SendWebPush implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels;

    public int $tries = 2;

    /** @param array<string, string> $payload */
    public function __construct(public int $userId, public array $payload) {}

    public function handle(PushSender $sender): void
    {
        if (! $sender->configured()) {
            return;
        }

        PushSubscription::query()->where('user_id', $this->userId)->get()->each(function (PushSubscription $sub) use ($sender) {
            if ($sender->send($sub, $this->payload) === false) {
                $sub->delete();
            }
        });
    }
}
