<?php

namespace Tests\Feature\Workspace;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Users\Models\User;
use Modules\Workspace\Models\PushSubscription;
use Modules\Workspace\Services\PushSender;
use Tests\TestCase;

/** In-memory stand-in for the Web Push gateway. */
class FakePushSender implements PushSender
{
    /** @var array<int, array{endpoint: string, payload: array<string, string>}> */
    public static array $sent = [];

    public function configured(): bool
    {
        return true;
    }

    public function send(PushSubscription $subscription, array $payload): ?bool
    {
        self::$sent[] = ['endpoint' => $subscription->endpoint, 'payload' => $payload];

        return true;
    }
}

abstract class WorkspaceTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        FakePushSender::$sent = [];
        $this->app->bind(PushSender::class, FakePushSender::class);
    }

    protected function user(string $role = 'member', array $attrs = []): User
    {
        return User::factory()->role($role)->create($attrs);
    }

    protected function subscribe(User $user, string $endpoint = 'https://push.example.test/abc'): void
    {
        PushSubscription::query()->create([
            'user_id' => $user->id, 'endpoint_hash' => hash('sha256', $endpoint), 'endpoint' => $endpoint,
            'public_key' => 'k', 'auth_token' => 'a',
        ]);
    }
}
