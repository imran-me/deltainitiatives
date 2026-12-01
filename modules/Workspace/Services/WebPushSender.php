<?php

namespace Modules\Workspace\Services;

use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Modules\Workspace\Models\PushSubscription;
use Throwable;

/** VAPID Web Push through minishlink/web-push. Keys come from .env, never from the repo. */
class WebPushSender implements PushSender
{
    public function configured(): bool
    {
        return class_exists(WebPush::class)
            && config('workspace.vapid.public') && config('workspace.vapid.private');
    }

    public function send(PushSubscription $subscription, array $payload): ?bool
    {
        // Also covers addresses saved before this rule: they are skipped, never contacted.
        if (! $this->configured() || ! PushSubscription::isAlertService($subscription->endpoint)) {
            return null;
        }

        try {
            $webPush = new WebPush(['VAPID' => [
                'subject' => config('workspace.vapid.subject'),
                'publicKey' => config('workspace.vapid.public'),
                'privateKey' => config('workspace.vapid.private'),
            ]], ['TTL' => 3600]);

            $report = $webPush->sendOneNotification(
                Subscription::create([
                    'endpoint' => $subscription->endpoint,
                    'publicKey' => $subscription->public_key,
                    'authToken' => $subscription->auth_token,
                    'contentEncoding' => $subscription->content_encoding,
                ]),
                json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            );

            if ($report->isSuccess()) {
                return true;
            }

            return $report->isSubscriptionExpired() ? false : null;
        } catch (Throwable $e) {
            Log::warning('Web push failed', ['error' => $e->getMessage()]);

            return null;
        }
    }
}
