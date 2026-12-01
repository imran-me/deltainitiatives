<?php

namespace Tests\Feature\Workspace;

use Modules\Workspace\Models\Board;
use Modules\Workspace\Models\Document;
use Modules\Workspace\Models\Meeting;

class MeetingsTest extends WorkspaceTestCase
{
    protected function schedule($director, array $invitees, array $over = [])
    {
        $this->actingAs($director)->post(route('admin.meetings.store'), $over + [
            'title' => 'Board review', 'starts_at' => now('Asia/Dhaka')->addDays(2)->format('Y-m-d\TH:i'),
            'location' => 'Uttara office', 'online_url' => 'https://meet.example.test/abc', 'invitees' => collect($invitees)->pluck('id')->all(),
            'agenda' => "Budget\nHiring\n",
        ])->assertRedirect();

        return Meeting::query()->latest('id')->firstOrFail();
    }

    public function test_directors_schedule_meetings_with_agenda_and_invitees_are_notified(): void
    {
        $director = $this->user('board_director');
        $member = $this->user('member');
        $this->subscribe($member);

        $meeting = $this->schedule($director, [$member]);

        $this->assertSame(['Budget', 'Hiring'], $meeting->agenda->pluck('title')->all());
        $this->assertTrue($meeting->invitees->contains($member));
        $this->assertSame('meeting', $member->notifications()->firstOrFail()->data['kind']);
        $this->assertCount(1, FakePushSender::$sent);
        $this->actingAs($member)->post(route('admin.meetings.store'), ['title' => 'x', 'starts_at' => now()->addDay()->toDateTimeString()])->assertForbidden();
    }

    public function test_only_invited_people_see_a_meeting_and_rsvp(): void
    {
        $director = $this->user('board_director');
        $invited = $this->user('member');
        $outsider = $this->user('member');
        $meeting = $this->schedule($director, [$invited]);

        $this->actingAs($invited)->get(route('admin.meetings.show', $meeting))->assertOk()->assertSee('Board review')->assertSee('Budget');
        $this->actingAs($outsider)->get(route('admin.meetings.show', $meeting))->assertForbidden();
        $this->actingAs($outsider)->get(route('admin.meetings.index'))->assertOk()->assertDontSee('Board review');
        $this->actingAs($outsider)->post(route('admin.meetings.rsvp', $meeting), ['rsvp' => 'yes'])->assertForbidden();

        $this->actingAs($invited)->post(route('admin.meetings.rsvp', $meeting), ['rsvp' => 'yes'])->assertRedirect();
        $this->assertSame('yes', $meeting->invitees()->first()->pivot->rsvp);
        $this->actingAs($invited)->post(route('admin.meetings.rsvp', $meeting), ['rsvp' => 'bogus'])->assertSessionHasErrors('rsvp');
    }

    public function test_minutes_and_action_items_become_board_tasks_in_one_click(): void
    {
        $director = $this->user('board_director');
        $member = $this->user('member');
        $meeting = $this->schedule($director, [$member]);
        $board = Board::createWithDefaults(['name' => 'Follow-ups'], $director);
        $board->members()->attach($member->id);

        $this->actingAs($member)->put(route('admin.meetings.minutes', $meeting), ['minutes' => 'x'])->assertForbidden();
        $this->actingAs($director)->put(route('admin.meetings.minutes', $meeting), ['minutes' => 'Agreed to hire one analyst.'])->assertRedirect();
        $this->assertSame('Agreed to hire one analyst.', $meeting->fresh()->minutes);

        $this->actingAs($director)->post(route('admin.meetings.actions.store', $meeting), ['title' => 'Draft job ad', 'assignee_id' => $member->id, 'due_date' => now()->addWeek()->toDateString()])->assertRedirect();
        $action = $meeting->actions()->firstOrFail();

        $this->actingAs($director)->post(route('admin.meetings.actions.task', $action), ['board_id' => $board->id])->assertRedirect();
        $task = $board->tasks()->firstOrFail();
        $this->assertSame('Draft job ad', $task->title);
        $this->assertTrue($task->assignees->contains($member));
        $this->assertSame($task->id, $action->fresh()->task_id);
        $this->assertTrue($member->notifications()->where('data', 'like', '%Task assigned to you%')->exists());

        $this->actingAs($director)->post(route('admin.meetings.actions.task', $action), ['board_id' => $board->id])->assertStatus(422);
        $other = Board::createWithDefaults(['name' => 'Private'], $this->user('board_director'));
        $action2 = $meeting->actions()->create(['title' => 'Another']);
        $this->actingAs($director)->post(route('admin.meetings.actions.task', $action2), ['board_id' => $other->id])->assertForbidden();
    }

    public function test_reminder_goes_out_one_hour_before_once(): void
    {
        $director = $this->user('board_director');
        $member = $this->user('member');
        $no = $this->user('member');
        $this->subscribe($member);
        $soon = $this->schedule($director, [$member, $no], ['starts_at' => now('Asia/Dhaka')->addMinutes(40)->format('Y-m-d\TH:i')]);
        $soon->invitees()->updateExistingPivot($no->id, ['rsvp' => 'no']);
        $this->schedule($director, [$member], ['title' => 'Far away', 'starts_at' => now('Asia/Dhaka')->addDays(3)->format('Y-m-d\TH:i')]);
        FakePushSender::$sent = [];

        $this->artisan('workspace:remind', ['--force' => true])->assertSuccessful();

        $titles = $member->notifications->pluck('data.title')->all();
        $this->assertContains('Meeting in about an hour', $titles);
        $this->assertSame(0, $no->notifications()->where('data', 'like', '%about an hour%')->count(), 'people who declined are not reminded');
        $this->assertCount(1, FakePushSender::$sent);
        $this->assertNotNull($soon->fresh()->reminded_at);

        $this->artisan('workspace:remind', ['--force' => true])->assertSuccessful();
        $this->assertSame(1, $member->notifications()->where('data', 'like', '%about an hour%')->count());
    }

    public function test_meetings_and_documents_appear_in_search_only_for_permitted_people(): void
    {
        $director = $this->user('board_director');
        $member = $this->user('member');
        $outsider = $this->user('member');
        $this->schedule($director, [$member], ['title' => 'Narwhal strategy']);
        Document::query()->create(['title' => 'Narwhal budget', 'visibility' => 'board', 'created_by' => $director->id]);

        $this->actingAs($member)->get(route('admin.search', ['q' => 'narwhal']))->assertSee('Narwhal strategy')->assertDontSee('Narwhal budget');
        $this->actingAs($director)->get(route('admin.search', ['q' => 'narwhal']))->assertSee('Narwhal strategy')->assertSee('Narwhal budget');
        $this->actingAs($outsider)->get(route('admin.search', ['q' => 'narwhal']))->assertDontSee('Narwhal');
    }

    public function test_the_organiser_is_already_invited_on_a_new_meeting(): void
    {
        $director = $this->user('board_director');
        $other = $this->user('board_director');

        $html = $this->actingAs($director)->get(route('admin.meetings.create'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/value="'.$director->id.'"\s+checked/', $html);
        $this->assertDoesNotMatchRegularExpression('/value="'.$other->id.'"\s+checked/', $html);
    }
}
