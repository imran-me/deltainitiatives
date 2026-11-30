<?php

namespace Tests\Feature\Users;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Modules\Users\Models\User;
use Modules\Users\Notifications\AccessRequestMail;
use Tests\TestCase;

class AccessRequestTest extends TestCase
{
    use RefreshDatabase;

    private function register(array $overrides = []): \Illuminate\Testing\TestResponse
    {
        return $this->post(route('admin.register.store'), $overrides + [
            'name' => 'Farhana Akter', 'email' => 'Farhana@Example.com', 'requested_role' => 'member',
            'password' => 'Str0ng-Passw0rd!', 'password_confirmation' => 'Str0ng-Passw0rd!',
        ]);
    }

    public function test_register_page_is_public_and_linked_from_sign_in(): void
    {
        $this->get(route('admin.register'))->assertOk()->assertSee('Choose a password')->assertSee('Co-founder')->assertDontSee('Director');
        $this->get(route('admin.login'))->assertOk()->assertSee('Request access');
    }

    public function test_registration_creates_a_pending_inactive_account_and_tells_approvers(): void
    {
        Notification::fake();
        $super = User::factory()->create(['role' => 'super_admin', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->register()->assertRedirect(route('admin.register.done'));

        $user = User::query()->where('email', 'farhana@example.com')->firstOrFail();
        $this->assertFalse($user->is_active);
        $this->assertSame('pending', $user->approval_status);
        $this->assertSame('member', $user->requested_role);
        Notification::assertSentTo([$super, $admin], AccessRequestMail::class);
    }

    public function test_board_request_only_notifies_super_admins(): void
    {
        Notification::fake();
        $super = User::factory()->create(['role' => 'super_admin', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->register(['requested_role' => 'board_director']);

        Notification::assertSentTo($super, AccessRequestMail::class);
        Notification::assertNotSentTo($admin, AccessRequestMail::class);
    }

    public function test_pending_account_cannot_sign_in_and_is_told_why(): void
    {
        Notification::fake();
        $this->register();

        $this->post(route('admin.login.store'), ['email' => 'farhana@example.com', 'password' => 'Str0ng-Passw0rd!'])
            ->assertSessionHasErrors(['email' => 'Your account is waiting for approval. You will get an e-mail as soon as an admin approves it.']);
        $this->assertGuest();
    }

    public function test_admin_approves_a_staff_request_and_the_own_password_then_works(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->register();
        $user = User::query()->where('email', 'farhana@example.com')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.users.requests'))->assertOk()->assertSee('Farhana Akter');
        $this->actingAs($admin)->post(route('admin.users.approve', $user), ['role' => 'member'])->assertRedirect();

        $user->refresh();
        $this->assertTrue($user->is_active);
        $this->assertSame('approved', $user->approval_status);
        $this->assertSame($admin->id, $user->reviewed_by);
        Notification::assertSentTo($user, AccessRequestMail::class, fn ($n) => $n->kind === 'approved');

        auth()->logout();
        $this->post(route('admin.login.store'), ['email' => 'farhana@example.com', 'password' => 'Str0ng-Passw0rd!'])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_admin_cannot_approve_board_admin_or_super_admin_roles(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->register(['requested_role' => 'board_director']);
        $user = User::query()->where('email', 'farhana@example.com')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.users.approve', $user), ['role' => 'board_director'])->assertForbidden();
        $this->actingAs($admin)->post(route('admin.users.approve', $user), ['role' => 'admin'])->assertForbidden();
        $this->actingAs($admin)->post(route('admin.users.reject', $user))->assertForbidden();
        $this->assertSame('pending', $user->fresh()->approval_status);
    }

    public function test_super_admin_approves_a_board_director(): void
    {
        Notification::fake();
        $super = User::factory()->create(['role' => 'super_admin', 'is_active' => true]);
        $this->register(['requested_role' => 'board_director']);
        $user = User::query()->where('email', 'farhana@example.com')->firstOrFail();

        $this->actingAs($super)->post(route('admin.users.approve', $user), ['role' => 'board_director'])->assertRedirect();
        $this->assertSame('board_director', $user->fresh()->role);
        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_activating_a_pending_account_on_the_edit_page_lets_it_sign_in(): void
    {
        Notification::fake();
        $super = User::factory()->create(['role' => 'super_admin', 'is_active' => true]);
        $this->register(['requested_role' => 'board_director']);
        $user = User::query()->where('email', 'farhana@example.com')->firstOrFail();

        $this->actingAs($super)->put(route('admin.users.update', $user), [
            'name' => $user->name, 'email' => $user->email, 'role' => 'board_director', 'is_active' => '1',
        ])->assertRedirect(route('admin.users.index'));
        $this->assertSame('approved', $user->fresh()->approval_status);

        auth()->logout();
        $this->post(route('admin.login.store'), ['email' => 'farhana@example.com', 'password' => 'Str0ng-Passw0rd!'])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_declined_request_stays_locked_and_is_told(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->register();
        $user = User::query()->where('email', 'farhana@example.com')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.users.reject', $user), ['review_note' => 'Not on the team list'])->assertRedirect();
        $this->assertSame('rejected', $user->fresh()->approval_status);
        Notification::assertSentTo($user, AccessRequestMail::class, fn ($n) => $n->kind === 'rejected');

        auth()->logout();
        $this->post(route('admin.login.store'), ['email' => 'farhana@example.com', 'password' => 'Str0ng-Passw0rd!'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_existing_address_gets_the_same_answer_and_no_duplicate(): void
    {
        Notification::fake();
        User::factory()->create(['email' => 'farhana@example.com', 'role' => 'editor', 'is_active' => true]);

        $this->register()->assertRedirect(route('admin.register.done'));
        $this->assertSame(1, User::query()->where('email', 'farhana@example.com')->count());
        $this->assertSame('editor', User::query()->where('email', 'farhana@example.com')->value('role'));
    }

    public function test_honeypot_blocks_bots(): void
    {
        $this->register(['website' => 'http://spam.example'])->assertRedirect(route('admin.register.done'));
        $this->assertDatabaseMissing('users', ['email' => 'farhana@example.com']);
    }
}
