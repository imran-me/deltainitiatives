<?php

namespace Tests\Feature\Workspace;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Workspace\Models\Channel;
use Modules\Workspace\Models\Message;
use Modules\Workspace\Services\Messenger;

class MessagingTest extends WorkspaceTestCase
{
    public function test_default_channels_exist_with_no_members(): void
    {
        $this->assertSame(0, \DB::table('channel_members')->count());
        $this->assertSame('role', Channel::query()->where('slug', 'board')->value('audience'));
        $this->assertSame('all', Channel::query()->where('slug', 'general')->value('audience'));
    }

    public function test_board_channel_is_for_directors_only_and_general_for_everyone(): void
    {
        $board = Channel::query()->where('slug', 'board')->firstOrFail();
        $general = Channel::query()->where('slug', 'general')->firstOrFail();
        $member = $this->user('member');
        $director = $this->user('board_director');

        $this->actingAs($member)->get(route('admin.messages.show', $board))->assertForbidden();
        $this->actingAs($member)->get(route('admin.messages.show', $general))->assertOk();
        $this->actingAs($director)->get(route('admin.messages.show', $board))->assertOk();
        $this->actingAs($member)->postJson(route('admin.messages.store', $board), ['body' => 'let me in'])->assertForbidden();
    }

    public function test_direct_messages_are_private_to_the_two_people_and_notify_the_receiver(): void
    {
        $a = $this->user('member', ['name' => 'Asha Rahman']);
        $b = $this->user('member');
        $c = $this->user('member');
        $this->subscribe($b);

        $this->actingAs($a)->post(route('admin.messages.dm', $b))->assertRedirect();
        $dm = Channel::query()->where('type', 'direct')->firstOrFail();

        $this->actingAs($a)->postJson(route('admin.messages.store', $dm), ['body' => 'Private hello'])->assertCreated();

        $this->actingAs($c)->get(route('admin.messages.show', $dm))->assertForbidden();
        $this->actingAs($c)->getJson(route('admin.messages.poll', $dm))->assertForbidden();

        $this->assertTrue($b->notifications()->where('data', 'like', '%Private hello%')->exists());
        $this->assertCount(1, FakePushSender::$sent);
        $this->assertSame(route('admin.messages.show', $dm), FakePushSender::$sent[0]['payload']['url']);
        $this->assertSame(1, Messenger::unreadTotal($b));
        $this->assertSame(0, Messenger::unreadTotal($a));
    }

    public function test_polling_returns_messages_and_marks_them_read(): void
    {
        $a = $this->user('member');
        $b = $this->user('member');
        $dm = Channel::directBetween($a, $b);
        Message::query()->create(['channel_id' => $dm->id, 'user_id' => $a->id, 'body' => 'ping']);

        $this->actingAs($b)->getJson(route('admin.messages.poll', $dm))
            ->assertOk()->assertJsonPath('messages.0.body', 'ping')->assertJsonPath('messages.0.mine', false)->assertJsonPath('unread_total', 0);
        $this->assertSame(0, Messenger::unreadTotal($b));
    }

    public function test_only_the_author_can_edit_or_delete_a_message(): void
    {
        $a = $this->user('member');
        $b = $this->user('member');
        $dm = Channel::directBetween($a, $b);
        $m = Message::query()->create(['channel_id' => $dm->id, 'user_id' => $a->id, 'body' => 'original']);

        $this->actingAs($b)->putJson(route('admin.messages.update', $m), ['body' => 'hack'])->assertForbidden();
        $this->actingAs($b)->deleteJson(route('admin.messages.destroy', $m))->assertForbidden();

        $this->actingAs($a)->putJson(route('admin.messages.update', $m), ['body' => 'edited'])->assertOk();
        $this->assertSame('edited', $m->fresh()->body);
        $this->assertNotNull($m->fresh()->edited_at);

        $this->actingAs($a)->deleteJson(route('admin.messages.destroy', $m))->assertOk();
        $this->assertSoftDeleted($m);
    }

    public function test_group_channels_need_membership_and_members_can_be_added(): void
    {
        $owner = $this->user('member');
        $friend = $this->user('member');
        $outsider = $this->user('member');

        $this->actingAs($owner)->post(route('admin.messages.channels.store'), ['name' => 'Design', 'members' => [$friend->id]])->assertRedirect();
        $channel = Channel::query()->where('name', 'Design')->firstOrFail();

        $this->actingAs($friend)->get(route('admin.messages.show', $channel))->assertOk();
        $this->actingAs($outsider)->get(route('admin.messages.show', $channel))->assertForbidden();
        $this->actingAs($outsider)->post(route('admin.messages.members.store', $channel), ['members' => [$outsider->id]])->assertForbidden();

        $this->actingAs($owner)->post(route('admin.messages.members.store', $channel), ['members' => [$outsider->id]])->assertRedirect();
        $this->actingAs($outsider)->get(route('admin.messages.show', $channel))->assertOk();
    }

    public function test_mentions_in_a_channel_notify_with_the_mention_kind(): void
    {
        $sender = $this->user('member');
        $target = $this->user('member', ['name' => 'Nadia Karim']);
        $this->subscribe($target);
        $general = Channel::query()->where('slug', 'general')->firstOrFail();

        $this->actingAs($sender)->postJson(route('admin.messages.store', $general), ['body' => 'Please check this @Nadia Karim'])->assertCreated();

        $note = $target->notifications()->firstOrFail();
        $this->assertSame('mention', $note->data['kind']);
        $this->assertCount(1, FakePushSender::$sent);
    }

    public function test_muted_users_get_the_bell_but_no_push(): void
    {
        $a = $this->user('member');
        $b = $this->user('member', ['push_dms' => false]);
        $this->subscribe($b);
        $dm = Channel::directBetween($a, $b);

        $this->actingAs($a)->postJson(route('admin.messages.store', $dm), ['body' => 'quiet'])->assertCreated();

        $this->assertSame(1, $b->notifications()->count());
        $this->assertSame([], FakePushSender::$sent);
    }

    public function test_attachments_are_private_and_served_only_to_channel_members(): void
    {
        Storage::fake('local');
        $a = $this->user('member');
        $b = $this->user('member');
        $c = $this->user('member');
        $dm = Channel::directBetween($a, $b);

        $this->actingAs($a)->post(route('admin.messages.store', $dm), ['file' => UploadedFile::fake()->create('plan.pdf', 20, 'application/pdf')], ['Accept' => 'application/json'])->assertCreated();
        $m = Message::query()->firstOrFail();
        Storage::disk('local')->assertExists($m->attachment_path);

        $this->actingAs($b)->get(route('admin.messages.attachment', $m))->assertOk();
        $this->actingAs($c)->get(route('admin.messages.attachment', $m))->assertForbidden();
    }

    public function test_empty_messages_are_rejected(): void
    {
        $a = $this->user('member');
        $general = Channel::query()->where('slug', 'general')->firstOrFail();

        $this->actingAs($a)->postJson(route('admin.messages.store', $general), ['body' => '   '])->assertStatus(422);
    }
}
