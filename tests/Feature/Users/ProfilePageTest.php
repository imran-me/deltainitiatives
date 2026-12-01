<?php

namespace Tests\Feature\Users;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Users\Models\User;
use Tests\TestCase;

class ProfilePageTest extends TestCase
{
    use RefreshDatabase;

    protected function person(string $role, array $attrs = []): User
    {
        return User::factory()->role($role)->create($attrs)->fresh();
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

        $staff = $this->person('member');
        $this->actingAs($staff);
        $this->get('/admin')->assertOk();
        $this->put(route('admin.profile.password'), [
            'current_password' => 'Password-123', 'password' => 'A-New-Passw0rd!', 'password_confirmation' => 'A-New-Passw0rd!',
        ])->assertRedirect(route('admin.dashboard'));
    }
}
