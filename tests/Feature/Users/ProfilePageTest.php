<?php

namespace Tests\Feature\Users;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Users\Models\User;
use Modules\Workspace\Models\PushSubscription;
use Modules\Workspace\Services\PushSender;
use Tests\Feature\Workspace\FakePushSender;
use Tests\Feature\Workspace\WorkspaceTestCase;

class ProfilePageTest extends WorkspaceTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    protected function person(string $role, array $attrs = []): User
    {
        return $this->user($role, $attrs)->fresh();
    }

    /** A JPEG with a hidden note, standing in for a GPS position. */
    protected function photo(string $secret = 'GPS 23.8103N'): UploadedFile
    {
        $canvas = imagecreatetruecolor(1200, 900);
        ob_start();
        imagejpeg($canvas, null, 70);
        $jpeg = (string) ob_get_clean();

        return UploadedFile::fake()->createWithContent('me.jpg', substr($jpeg, 0, 2)."\xFF\xFE".pack('n', strlen($secret) + 2).$secret.substr($jpeg, 2));
    }

    public function test_a_feed_member_never_lands_on_a_page_they_cannot_open(): void
    {
        $member = $this->person('feed_member', ['must_change_password' => true]);
        $this->actingAs($member);

        // First sign-in: they choose a new password, then go to the feed.
        $this->put(route('admin.profile.password'), [
            'current_password' => 'Password-123', 'password' => 'A-New-Passw0rd!', 'password_confirmation' => 'A-New-Passw0rd!',
        ])->assertRedirect(route('feed.index'));
        $this->assertFalse($member->fresh()->must_change_password);

        // The installed app opens /admin.
        $this->get('/admin')->assertRedirect(route('feed.index'));
        $this->get(route('admin.directory.index'))->assertForbidden(); // other staff pages still say no
        $this->get(route('admin.profile.edit'))->assertOk();
        $this->get(route('admin.notifications.index'))->assertOk();

        $staff = $this->person('member');
        $this->actingAs($staff);
        $this->get('/admin')->assertOk();
        $this->put(route('admin.profile.password'), [
            'current_password' => 'Password-123', 'password' => 'A-New-Passw0rd!', 'password_confirmation' => 'A-New-Passw0rd!',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_staff_edit_their_details_and_a_missing_field_clears_nothing(): void
    {
        $user = $this->person('member', ['name' => 'Old Name', 'email' => 'old@example.test', 'title' => 'Old title', 'phone' => '111']);
        $this->actingAs($user);

        $this->put(route('admin.profile.update'), ['name' => 'New Name', 'email' => 'old@example.test', 'title' => 'New title', 'phone' => '+880 1700-000000'])
            ->assertSessionHasNoErrors();
        $this->assertSame(['New Name', 'New title', '+880 1700-000000'], [$user->fresh()->name, $user->fresh()->title, $user->fresh()->phone]);

        $this->put(route('admin.profile.update'), ['name' => 'New Name', 'email' => 'old@example.test']);
        $this->assertSame(['New title', '+880 1700-000000'], [$user->fresh()->title, $user->fresh()->phone]);

        $this->put(route('admin.profile.update'), ['name' => 'New Name', 'email' => 'old@example.test', 'title' => '', 'phone' => '']);
        $this->assertSame([null, null], [$user->fresh()->title, $user->fresh()->phone]); // emptied on purpose

        $this->put(route('admin.profile.update'), ['name' => 'New Name', 'email' => 'old@example.test', 'phone' => 'call me'])->assertSessionHasErrorsIn('details', 'phone');

        // A new e-mail needs the current password.
        $this->put(route('admin.profile.update'), ['name' => 'New Name', 'email' => 'new@example.test'])->assertSessionHasErrorsIn('details', 'current_password');
        $this->put(route('admin.profile.update'), ['name' => 'New Name', 'email' => 'new@example.test', 'current_password' => 'wrong'])->assertSessionHasErrorsIn('details', 'current_password');
        $this->assertSame('old@example.test', $user->fresh()->email);
        $this->put(route('admin.profile.update'), ['name' => 'New Name', 'email' => 'New@example.test', 'current_password' => 'Password-123'])->assertSessionHasNoErrors();
        $this->assertSame('new@example.test', $user->fresh()->email);
    }

    public function test_nobody_can_change_their_role_or_status_from_their_profile(): void
    {
        $user = $this->person('feed_member', ['email' => 'fm@example.test']);
        $this->actingAs($user);
        $this->put(route('admin.profile.update'), [
            'name' => 'Member', 'email' => 'fm@example.test', 'title' => 'Director', 'phone' => '123',
            'role' => 'super_admin', 'is_active' => '0', 'must_change_password' => '1', 'approval_status' => 'approved',
            'photo_path' => '../.env', 'public_photo_path' => '../.env',
        ]);

        $user->refresh();
        $this->assertSame(['Member', 'feed_member', true, false], [$user->name, $user->role, $user->is_active, $user->must_change_password]);
        $this->assertSame([null, null, null, null], [$user->title, $user->phone, $user->photo_path, $user->public_photo_path]); // staff details are for staff
    }

    public function test_the_staff_photo_is_private_redrawn_and_separate_from_the_public_one(): void
    {
        $user = $this->person('member');
        $this->actingAs($user);

        $this->post(route('admin.profile.photo'), ['photo' => $this->photo()])->assertSessionHasNoErrors();
        $first = $user->fresh()->photo_path;
        $size = getimagesizefromstring(Storage::get($first));
        $this->assertSame([512, 512], [$size[0], $size[1]]);
        $this->assertStringNotContainsString('GPS', Storage::get($first));
        $this->assertNull($user->fresh()->public_photo_path);
        $this->get(route('feed.photo', $user))->assertNotFound();

        $this->post(route('admin.profile.photo'), ['photo' => $this->photo()]);
        Storage::assertMissing($first);
        $second = $user->fresh()->photo_path;

        // The public photo changes nothing about the staff one, and the other way round.
        $this->post(route('admin.profile.public'), ['headline' => 'Researcher', 'public_photo' => $this->photo()])->assertSessionHasNoErrors();
        $user->refresh();
        $public = $user->public_photo_path;
        $this->assertSame([$second, 'Researcher'], [$user->photo_path, $user->public_headline]);
        $this->assertStringNotContainsString('GPS', Storage::disk('local')->get($public));

        $this->post(route('admin.profile.photo'), ['remove_photo' => '1'])->assertSessionHasNoErrors();
        $user->refresh();
        $this->assertSame([null, $public], [$user->photo_path, $user->public_photo_path]);
        Storage::assertMissing($second);
        Storage::disk('local')->assertExists($public);

        $this->post(route('admin.profile.public'), ['headline' => '', 'remove_public_photo' => '1']);
        $this->assertSame([null, null], [$user->fresh()->public_photo_path, $user->fresh()->public_headline]);
        Storage::disk('local')->assertMissing($public);
    }

    public function test_bad_photos_are_refused_beside_their_own_form_and_the_old_photo_stays(): void
    {
        $user = $this->person('member');
        $this->actingAs($user);
        $this->post(route('admin.profile.photo'), ['photo' => $this->photo()]);
        $this->post(route('admin.profile.public'), ['headline' => 'Keep me', 'public_photo' => $this->photo()]);
        $before = $user->fresh()->only(['photo_path', 'public_photo_path', 'public_headline']);

        $fake = fn () => UploadedFile::fake()->createWithContent('x.jpg', '<?php echo 1;');
        $whole = $this->photo(); // kept, so its temporary file stays until it is read
        $start = substr((string) file_get_contents($whole->getRealPath()), 0, 60);
        $broken = fn () => UploadedFile::fake()->createWithContent('x.jpg', $start);
        $svg = fn () => UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>');

        foreach ([$fake, $broken, $svg] as $bad) {
            $this->post(route('admin.profile.photo'), ['photo' => $bad()])->assertSessionHasErrorsIn('staffPhoto', 'photo');
            $this->post(route('admin.profile.public'), ['headline' => 'Changed', 'public_photo' => $bad()])->assertSessionHasErrorsIn('publicProfile', 'public_photo');
        }
        $this->post(route('admin.profile.photo'))->assertSessionHasErrorsIn('staffPhoto', 'photo');

        $this->assertSame($before, $user->fresh()->only(['photo_path', 'public_photo_path', 'public_headline']));
        Storage::assertExists($before['photo_path']);
        Storage::disk('local')->assertExists($before['public_photo_path']);
        $this->assertCount(1, Storage::allFiles('workspace/photos'));
    }

    public function test_a_feed_member_has_a_public_profile_but_no_staff_photo(): void
    {
        $member = $this->person('feed_member');
        $this->actingAs($member);
        $this->post(route('admin.profile.photo'), ['photo' => $this->photo()])->assertForbidden();
        $this->post(route('admin.profile.public'), ['headline' => 'Student', 'public_photo' => $this->photo()])->assertSessionHasNoErrors();
        $this->assertSame('Student', $member->fresh()->public_headline);
        $this->get(route('admin.profile.edit'))->assertOk()->assertDontSee('name="phone"', false)->assertDontSee(route('admin.profile.photo'), false);

        auth()->logout();
        $this->post(route('admin.profile.public'), ['headline' => 'X'])->assertRedirect(route('admin.login'));
        $this->post(route('admin.profile.photo'))->assertRedirect(route('admin.login'));
    }

    public function test_no_page_code_is_shown_to_people(): void
    {
        foreach (['board_director', 'feed_member'] as $role) {
            $this->actingAs($this->person($role));
            foreach (['admin.profile.edit', 'admin.notifications.index'] as $name) {
                $text = strip_tags((string) preg_replace('#<(script|style)\b.*?</\1>#s', '', $this->get(route($name))->assertOk()->getContent()));
                $this->assertDoesNotMatchRegularExpression('/@(if|else|endif|foreach|endforeach|php|include)\b|\{\{|\$staff|\$user/', $text, $role.' '.$name);
            }
        }
    }

    public function test_errors_show_only_in_the_form_they_belong_to(): void
    {
        $this->actingAs($this->person('member'));
        $html = $this->from(route('admin.profile.edit'))->followingRedirects()->put(route('admin.profile.password'), [
            'current_password' => 'wrong', 'password' => 'A-New-Passw0rd!', 'password_confirmation' => 'A-New-Passw0rd!',
        ])->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'aria-invalid="true"'));
    }

    public function test_a_test_alert_goes_only_to_the_device_that_asked(): void
    {
        $user = $this->person('feed_member');
        $other = $this->person('member');
        $this->subscribe($user, 'https://fcm.googleapis.com/fcm/send/mine');
        $this->subscribe($user, 'https://fcm.googleapis.com/fcm/send/my-other');
        $this->subscribe($other, 'https://fcm.googleapis.com/fcm/send/theirs');

        $this->postJson(route('admin.push.test'), ['endpoint' => 'https://fcm.googleapis.com/fcm/send/mine'])->assertUnauthorized();
        $this->actingAs($user);
        $this->postJson(route('admin.push.test'), ['endpoint' => 'https://fcm.googleapis.com/fcm/send/mine'])->assertOk()->assertJson(['sent' => true]);
        $this->assertSame(['https://fcm.googleapis.com/fcm/send/mine'], array_column(FakePushSender::$sent, 'endpoint'));
        $this->assertSame(0, $user->notifications()->count()); // a test isn't kept in the list

        $this->postJson(route('admin.push.test'), ['endpoint' => 'https://fcm.googleapis.com/fcm/send/theirs'])->assertNotFound();
        $this->postJson(route('admin.push.test'), [])->assertStatus(422);
        $this->assertCount(1, FakePushSender::$sent);
    }

    public function test_an_ended_subscription_is_reported_and_forgotten(): void
    {
        $this->app->bind(PushSender::class, fn () => new class implements PushSender
        {
            public function configured(): bool
            {
                return true;
            }

            public function send(PushSubscription $subscription, array $payload): ?bool
            {
                return false;
            }
        });
        $user = $this->person('member');
        $this->subscribe($user, 'https://fcm.googleapis.com/fcm/send/old');
        $this->actingAs($user)->postJson(route('admin.push.test'), ['endpoint' => 'https://fcm.googleapis.com/fcm/send/old'])
            ->assertOk()->assertJson(['sent' => false, 'expired' => true]);
        $this->assertSame(0, PushSubscription::query()->count());
    }
}
