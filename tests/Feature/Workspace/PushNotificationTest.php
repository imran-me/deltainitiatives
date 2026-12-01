<?php

namespace Tests\Feature\Workspace;

use Modules\Workspace\Models\PushSubscription;
use Modules\Workspace\Services\Notifier;

class PushNotificationTest extends WorkspaceTestCase
{
    public function test_a_device_can_subscribe_and_unsubscribe(): void
    {
        $user = $this->user('member');
        $payload = ['endpoint' => 'https://fcm.googleapis.com/fcm/send/device-1', 'keys' => ['p256dh' => 'pk', 'auth' => 'au'], 'contentEncoding' => 'aes128gcm'];

        $this->actingAs($user)->postJson(route('admin.push.subscribe'), $payload)->assertCreated();
        $this->actingAs($user)->postJson(route('admin.push.subscribe'), $payload)->assertCreated();
        $this->assertSame(1, PushSubscription::query()->where('user_id', $user->id)->count());

        $this->actingAs($user)->postJson(route('admin.push.unsubscribe'), ['endpoint' => $payload['endpoint']])->assertOk();
        $this->assertSame(0, PushSubscription::query()->count());
    }

    public function test_subscribing_needs_a_valid_payload_and_a_signed_in_user(): void
    {
        $this->postJson(route('admin.push.subscribe'), [])->assertUnauthorized();
        $this->actingAs($this->user('member'))->postJson(route('admin.push.subscribe'), ['endpoint' => 'nope'])->assertStatus(422);
    }

    public function test_only_the_browsers_own_alert_services_are_accepted(): void
    {
        foreach (['https://fcm.googleapis.com/fcm/send/x', 'https://updates.push.services.mozilla.com/wpush/v2/x',
            'https://wns2-sg2p.notify.windows.com/w/?token=x', 'https://web.push.apple.com/x', 'https://FCM.googleapis.com:443/x'] as $good) {
            $this->assertTrue(PushSubscription::isAlertService($good), $good);
        }

        $this->actingAs($this->user('member'));
        foreach (['http://fcm.googleapis.com/x', 'https://127.0.0.1/x', 'https://localhost/x', 'https://169.254.169.254/latest/meta-data', 'https://example.com/x',
            'https://fcm.googleapis.com.example.com/x', 'https://evilfcm.googleapis.com.test/x', 'https://notfcm.googleapis.com@127.0.0.1/x',
            'https://fcm.googleapis.com@example.com/x', 'https://fcm.googleapis.com:8080/x', 'https://example.com/?fcm.googleapis.com',
            'https://example.com\@fcm.googleapis.com/x', 'https://xfcm.googleapis.com/x'] as $bad) {
            $this->assertFalse(PushSubscription::isAlertService($bad), $bad);
            $this->postJson(route('admin.push.subscribe'), ['endpoint' => $bad, 'keys' => ['p256dh' => 'pk', 'auth' => 'au']])->assertStatus(422);
        }
        $this->assertSame(0, PushSubscription::query()->count());
    }

    public function test_users_cannot_remove_other_peoples_devices(): void
    {
        $owner = $this->user('member');
        $other = $this->user('member');
        $this->subscribe($owner, 'https://push.example.test/owner');

        $this->actingAs($other)->postJson(route('admin.push.unsubscribe'), ['endpoint' => 'https://push.example.test/owner'])->assertOk();
        $this->assertSame(1, PushSubscription::query()->count());
    }

    public function test_notifier_pushes_per_the_users_mute_settings(): void
    {
        $user = $this->user('member', ['push_mentions' => false]);
        $this->subscribe($user);
        $notifier = app(Notifier::class);

        $notifier->send($user, 'mention', 'Muted', 'body', '/admin/x');
        $this->assertSame([], FakePushSender::$sent);

        $notifier->send($user, 'task', 'Task!', 'body', '/admin/boards/1?task=2');
        $this->assertCount(1, FakePushSender::$sent);
        $this->assertSame('Task!', FakePushSender::$sent[0]['payload']['title']);
        $this->assertSame(2, $user->notifications()->count(), 'the bell always records it');

        $notifier->send($user, 'post', 'Post approved', 'body', '/admin/posts');
        $this->assertCount(1, FakePushSender::$sent, 'post decisions never push');
    }

    public function test_deactivated_users_receive_nothing(): void
    {
        $user = $this->user('member', ['is_active' => false]);
        $this->subscribe($user);
        app(Notifier::class)->send($user, 'dm', 'Hi', 'x', '/admin');

        $this->assertSame(0, $user->notifications()->count());
        $this->assertSame([], FakePushSender::$sent);
    }

    public function test_notifications_page_preferences_open_and_read_all(): void
    {
        $user = $this->user('member');
        app(Notifier::class)->send($user, 'dm', 'New DM', 'Hello', route('admin.messages.index'));
        $id = $user->notifications()->firstOrFail()->id;

        $this->actingAs($user)->get(route('admin.notifications.index'))->assertOk()->assertSee('New DM')->assertSee('Turn on notifications');
        $this->actingAs($user)->get(route('admin.notifications.open', $id))->assertRedirect(route('admin.messages.index'));
        $this->assertNotNull($user->notifications()->firstOrFail()->read_at);

        $this->actingAs($user)->put(route('admin.notifications.preferences'), ['push_tasks' => '1'])->assertRedirect();
        $user->refresh();
        $this->assertTrue($user->push_tasks);
        $this->assertFalse($user->push_dms);
        $this->assertFalse($user->push_mentions);
    }

    public function test_other_peoples_notifications_cannot_be_opened(): void
    {
        $a = $this->user('member');
        $b = $this->user('member');
        app(Notifier::class)->send($a, 'dm', 'Secret', 'x', '/admin');

        $this->actingAs($b)->get(route('admin.notifications.open', $a->notifications()->firstOrFail()->id))->assertNotFound();
    }

    public function test_vapid_command_and_static_pwa_files_exist(): void
    {
        $this->assertFileExists(public_path('sw.js'));
        $this->assertStringContainsString('"start_url": "/admin"', file_get_contents(public_path('manifest.webmanifest')));
        $this->assertStringContainsString('notificationclick', file_get_contents(public_path('sw.js')));
        $this->artisan('workspace:vapid-keys')->expectsOutputToContain('VAPID_PUBLIC_KEY=')->assertSuccessful();
    }
}
