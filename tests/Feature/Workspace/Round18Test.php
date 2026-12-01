<?php

namespace Tests\Feature\Workspace;

use Modules\Workspace\Models\Board;

class Round18Test extends WorkspaceTestCase
{
    protected function taskDue(string $due, $assignee, array $extra = [])
    {
        $director = $this->user('board_director');
        $board = Board::createWithDefaults(['name' => 'Ops'], $director);
        $board->members()->attach($assignee->id);
        $task = $board->tasks()->create(['title' => 'File report', 'column_id' => $board->columns()->first()->id, 'position' => 0, 'due_date' => $due] + $extra);
        $task->assignees()->attach($assignee->id);

        return $task;
    }

    public function test_due_tomorrow_and_overdue_reminders_go_out_once_a_day_with_push(): void
    {
        $member = $this->user('member');
        $this->subscribe($member);
        $tomorrow = $this->taskDue(now('Asia/Dhaka')->addDay()->toDateString(), $member);
        $overdue = $this->taskDue(now('Asia/Dhaka')->subDays(2)->toDateString(), $member);
        $later = $this->taskDue(now('Asia/Dhaka')->addDays(5)->toDateString(), $member);

        $this->artisan('workspace:remind', ['--force' => true])->assertSuccessful();
        $this->assertSame(2, $member->notifications()->count());
        $this->assertCount(2, FakePushSender::$sent);
        $titles = $member->notifications->pluck('data.title')->all();
        $this->assertContains('Task due tomorrow', $titles);
        $this->assertContains('Task overdue', $titles);

        $this->artisan('workspace:remind', ['--force' => true])->assertSuccessful();
        $this->assertSame(2, $member->notifications()->count(), 'at most once a day');

        $this->travel(1)->days();
        $this->artisan('workspace:remind', ['--force' => true])->assertSuccessful();
        $this->assertGreaterThanOrEqual(3, $member->notifications()->count(), 'overdue repeats the next day');
    }

    public function test_completed_tasks_and_muted_users_do_not_get_pushes(): void
    {
        $member = $this->user('member', ['push_tasks' => false]);
        $this->subscribe($member);
        $this->taskDue(now('Asia/Dhaka')->addDay()->toDateString(), $member);
        $this->taskDue(now('Asia/Dhaka')->subDay()->toDateString(), $member, ['completed_at' => now()]);

        $this->artisan('workspace:remind', ['--force' => true])->assertSuccessful();

        $this->assertSame(1, $member->notifications()->count());
        $this->assertSame([], FakePushSender::$sent);
    }

    public function test_digest_email_is_off_by_default_and_sent_only_to_opted_in_users(): void
    {
        $off = $this->user('member');
        $on = $this->user('member', ['digest_email' => true]);
        $this->taskDue(now('Asia/Dhaka')->addDay()->toDateString(), $off);
        $this->taskDue(now('Asia/Dhaka')->addDay()->toDateString(), $on);

        $this->assertFalse($off->fresh()->digest_email);
        $this->artisan('workspace:digest')->assertSuccessful();

        $messages = app('mail.manager')->mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $this->assertSame($on->email, $messages[0]->getEnvelope()->getRecipients()[0]->getAddress());
        // The real text: the encoded form breaks long lines, which split these words for some name lengths.
        $this->assertStringContainsString('File report', (string) $messages[0]->getOriginalMessage()->getTextBody());
    }

    public function test_digest_preference_can_be_switched_on(): void
    {
        $user = $this->user('member');
        $this->actingAs($user)->put(route('admin.notifications.preferences'), ['digest_email' => '1'])->assertRedirect();
        $this->assertTrue($user->fresh()->digest_email);
        $this->actingAs($user)->get(route('admin.notifications.index'))->assertOk()->assertSee('Daily task summary (e-mail)');
    }

    public function test_phone_layout_has_a_bottom_nav_and_install_button(): void
    {
        $member = $this->user('member');
        $this->actingAs($member)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('aria-label="Quick navigation"', false)->assertSee('Messages')->assertSee('Alerts')->assertSee('data-install', false);

        $this->actingAs($this->user('reviewer'))->get(route('admin.dashboard'))->assertOk()->assertDontSee('>Messages<', false);
    }

    public function test_reminder_and_digest_jobs_are_scheduled(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('workspace:remind')->assertSuccessful();
    }
}
