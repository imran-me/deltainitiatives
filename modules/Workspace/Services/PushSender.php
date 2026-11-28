<?php

namespace Modules\Workspace\Services;

use Modules\Workspace\Models\PushSubscription;

/** Contract for delivering one Web Push message. Bound in the provider; faked in tests. */
interface PushSender
{
    public function configured(): bool;

    /**
     * @param  array<string, string>  $payload  title, body, url, tag
     * @return bool|null  true = delivered, false = subscription is gone (delete it), null = temporary failure
     */
    public function send(PushSubscription $subscription, array $payload): ?bool;
}
