<?php

namespace Tests\Feature\Workspace;

use Modules\Workspace\Models\Channel;
use Modules\Workspace\Models\Poll;

class PollsTest extends WorkspaceTestCase
{
    protected function make($creator, array $over = []): Poll
    {
        $this->actingAs($creator)->post(route('admin.polls.store'), $over + [
            'title' => 'Approve FY budget', 'type' => 'resolution', 'audience' => 'role', 'audience_role' => 'board_director',
            'deadline_at' => now('Asia/Dhaka')->addDays(2)->format('Y-m-d\TH:i'), 'quorum' => 2,
        ])->assertRedirect();

        return Poll::query()->latest('id')->firstOrFail();
    }

    public function test_only_directors_create_polls_and_voters_are_notified(): void
    {
        $director = $this->user('board_director');
        $second = $this->user('board_director');
        $member = $this->user('member');
        $this->subscribe($second);

        $this->actingAs($member)->get(route('admin.polls.create'))->assertForbidden();
        $poll = $this->make($director);

        $this->assertSame(['Yes', 'No', 'Abstain'], $poll->options);
        $this->assertSame('poll', $second->notifications()->firstOrFail()->data['kind']);
        $this->assertCount(1, FakePushSender::$sent);
        $this->actingAs($member)->get(route('admin.polls.show', $poll))->assertForbidden();
    }

    public function test_eligible_people_vote_once_and_can_change_until_the_deadline(): void
    {
        $director = $this->user('board_director');
        $second = $this->user('board_director');
        $poll = $this->make($director);

        $this->actingAs($second)->post(route('admin.polls.vote', $poll), ['choice' => 'No'])->assertRedirect();
        $this->actingAs($second)->post(route('admin.polls.vote', $poll), ['choice' => 'Yes'])->assertRedirect();
        $this->assertSame(1, $poll->votes()->count());
        $this->assertSame('Yes', $poll->votes()->first()->choice);

        $this->actingAs($second)->post(route('admin.polls.vote', $poll), ['choice' => 'Maybe'])->assertSessionHasErrors('choice');
    }

    public function test_chosen_people_audience_and_ineligible_voters(): void
    {
        $director = $this->user('board_director');
        $chosen = $this->user('member');
        $other = $this->user('member');
        $poll = $this->make($director, ['type' => 'poll', 'options' => "Mon\nTue\nWed", 'audience' => 'users', 'audience_role' => null, 'voters' => [$chosen->id], 'quorum' => 0]);

        $this->assertSame(['Mon', 'Tue', 'Wed'], $poll->options);
        $this->actingAs($chosen)->post(route('admin.polls.vote', $poll), ['choice' => 'Tue'])->assertRedirect();
        $this->actingAs($other)->post(route('admin.polls.vote', $poll), ['choice' => 'Tue'])->assertForbidden();
        $this->actingAs($other)->get(route('admin.polls.show', $poll))->assertForbidden();
    }

    public function test_only_directors_see_who_voted_what(): void
    {
        $director = $this->user('board_director');
        $mira = $this->user('member', ['name' => 'Mira Member']);
        $noor = $this->user('member', ['name' => 'Noor Voter']);
        $poll = $this->make($director, ['audience' => 'users', 'audience_role' => null, 'voters' => [$mira->id, $noor->id], 'quorum' => 0]);
        $this->actingAs($noor)->post(route('admin.polls.vote', $poll), ['choice' => 'Yes'])->assertRedirect();

        $this->actingAs($director)->get(route('admin.polls.show', $poll))->assertOk()->assertSee('Who voted what')->assertSee('Noor Voter');
        $this->actingAs($mira)->get(route('admin.polls.show', $poll))->assertOk()->assertDontSee('Who voted what')->assertDontSee('Noor Voter');
    }

    public function test_deadline_locks_the_result_and_posts_it_to_the_board_channel(): void
    {
        $director = $this->user('board_director');
        $second = $this->user('board_director');
        $third = $this->user('board_director');
        $poll = $this->make($director);

        $this->actingAs($second)->post(route('admin.polls.vote', $poll), ['choice' => 'Yes']);
        $this->actingAs($third)->post(route('admin.polls.vote', $poll), ['choice' => 'No']);
        $this->actingAs($director)->post(route('admin.polls.vote', $poll), ['choice' => 'Yes']);

        $this->travel(3)->days();
        $this->actingAs($second)->post(route('admin.polls.vote', $poll), ['choice' => 'No'])->assertStatus(422);

        $this->artisan('workspace:remind', ['--force' => true])->assertSuccessful();

        $poll->refresh();
        $this->assertNotNull($poll->closed_at);
        $this->assertSame('Passed', $poll->result['outcome']);
        $this->assertSame(2, $poll->result['counts']['Yes']);
        $this->assertTrue($poll->result['quorum_met']);

        $board = Channel::query()->where('slug', 'board')->firstOrFail();
        $this->assertTrue($board->messages()->where('body', 'like', '%Result: Passed%')->exists());

        $this->artisan('workspace:remind', ['--force' => true]);
        $this->assertSame(1, $board->messages()->where('body', 'like', '%Result:%')->count(), 'posted only once');
        $this->actingAs($second)->get(route('admin.polls.show', $poll))->assertSee('Passed');
    }

    public function test_quorum_must_be_met_and_directors_can_close_early(): void
    {
        $director = $this->user('board_director');
        $second = $this->user('board_director');
        $poll = $this->make($director, ['quorum' => 3]);
        $this->actingAs($second)->post(route('admin.polls.vote', $poll), ['choice' => 'Yes']);

        $this->actingAs($second)->post(route('admin.polls.close', $poll))->assertRedirect(); // directors manage polls
        $poll->refresh();
        $this->assertSame('No quorum', $poll->result['outcome']);
        $this->assertFalse($poll->result['quorum_met']);

        $member = $this->user('member');
        $this->actingAs($member)->post(route('admin.polls.close', $poll))->assertForbidden();
    }

    public function test_the_vote_form_starts_with_co_founders_and_says_how_many_can_vote(): void
    {
        $director = $this->user('board_director');
        $this->user('board_director');
        $this->user('super_admin');

        $html = $this->actingAs($director)->get(route('admin.polls.create'))->assertOk()->getContent();

        preg_match('/<select name="audience_role".*?<\/select>/s', $html, $select);
        preg_match('/<option value="([^"]+)"[^>]*>([^<]+)</', $select[0], $first);
        $this->assertSame(['board_director', 'Co-founder (2)'], [$first[1], trim($first[2])]);
    }

    public function test_a_wrong_vote_form_comes_back_with_a_message_and_creates_nothing(): void
    {
        $director = $this->user('board_director');
        $good = ['title' => 'Lunch', 'type' => 'poll', 'options' => "Rice\nBread", 'audience' => 'role', 'audience_role' => 'board_director',
            'deadline_at' => now('Asia/Dhaka')->addDay()->format('Y-m-d\TH:i')];

        foreach ([
            'deadline_at' => ['deadline_at' => now('Asia/Dhaka')->subDay()->format('Y-m-d\TH:i')],
            'options' => ['options' => 'Only one'],
            'voters' => ['audience' => 'users', 'voters' => []],
            'audience_role' => ['audience_role' => null],
        ] as $field => $change) {
            $this->actingAs($director)->from(route('admin.polls.create'))->post(route('admin.polls.store'), $change + $good)
                ->assertRedirect(route('admin.polls.create'))->assertSessionHasErrors($field);
        }

        $this->assertSame(0, Poll::query()->count());
        $this->actingAs($director)->post(route('admin.polls.store'), $good)->assertSessionHasNoErrors();
        $this->assertSame(1, Poll::query()->count());
    }

    public function test_a_background_check_does_not_use_up_a_form_message(): void
    {
        $director = $this->user('board_director');
        $this->actingAs($director)->from(route('admin.polls.create'))
            ->post(route('admin.polls.store'), ['title' => 'Keep my text', 'type' => 'poll'])->assertSessionHasErrors('deadline_at');

        // The chat on every admin page checks for messages, sometimes before the form comes back.
        $this->actingAs($director)->getJson(route('admin.messages.widget'))->assertOk();
        $this->actingAs($director)->getJson(route('admin.messages.widget'))->assertOk();

        $this->actingAs($director)->get(route('admin.polls.create'))->assertOk()->assertSee('Keep my text')->assertSee('deadline at field is required');
        // It still shows only once.
        $this->actingAs($director)->get(route('admin.polls.create'))->assertOk()->assertDontSee('Keep my text');
    }
}
