<?php

namespace Tests\Feature\Workspace;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Workspace\Models\Channel;
use Modules\Workspace\Models\Message;
use Modules\Workspace\Models\Space;
use Modules\Workspace\Services\Messenger;

/** Owner's list, 1 Dec 2026: everyone listed, Seen, reactions, replies, forwarding, pins, groups. */
class MessengerFeaturesTest extends WorkspaceTestCase
{
    private function group(array $members, array $attributes = []): Channel
    {
        $channel = Channel::query()->create($attributes + [
            'name' => 'Launch', 'slug' => 'launch-'.uniqid(), 'type' => 'channel', 'audience' => 'members', 'created_by' => $members[0]->id,
        ]);
        $channel->members()->sync(array_map(fn ($u) => $u->id, $members));

        return $channel->fresh();
    }

    private function say(Channel $channel, $user, string $body = 'Hello'): Message
    {
        return Message::query()->create(['channel_id' => $channel->id, 'user_id' => $user->id, 'body' => $body]);
    }

    public function test_everyone_is_listed_even_without_a_chat_but_not_inactive_people(): void
    {
        $me = $this->user('member');
        $this->user('board_director', ['name' => 'Quiet Colleague']);
        $this->user('member', ['name' => 'Gone Person', 'is_active' => false]);

        $this->actingAs($me)->get(route('admin.messages.index'))->assertOk()
            ->assertSee('More people')->assertSee('Quiet Colleague')->assertDontSee('Gone Person');
        $html = $this->getJson(route('admin.messages.list'))->assertOk()->json('html');
        $this->assertStringContainsString('Quiet Colleague', $html);
        $this->assertStringNotContainsString('Gone Person', $html);
    }

    public function test_seen_and_unread_follow_the_exact_message_even_within_one_second(): void
    {
        $this->freezeTime();
        [$a, $b] = [$this->user('member'), $this->user('member')];
        $chat = Channel::directBetween($a, $b);
        $first = $this->say($chat, $a, 'One');

        $this->assertSame([], $this->actingAs($a)->getJson(route('admin.messages.poll', $chat))->json('reads'));
        $this->actingAs($b)->getJson(route('admin.messages.poll', $chat))->assertOk();
        $second = $this->say($chat, $a, 'Two'); // same frozen second as B's read

        $reads = $this->actingAs($a)->getJson(route('admin.messages.poll', $chat))->json('reads');
        $this->assertSame($first->id, $reads[0]['upto']);
        $this->assertLessThan($second->id, $reads[0]['upto']);
        $this->assertSame([$chat->id => 1], Messenger::unreadByChannel($b));

        Messenger::markRead($chat, $b, $second->id);
        Messenger::markRead($chat, $b, $first->id); // an older tab can't move it back
        $this->assertSame([], Messenger::unreadByChannel($b));
        $this->assertSame([], Messenger::unreadByChannel($a), 'Your own messages are never unread.');
    }

    public function test_reactions_toggle_replace_and_reject_unknown_values(): void
    {
        [$a, $b] = [$this->user('member'), $this->user('member')];
        $message = $this->say($this->group([$a, $b]), $a);

        $this->actingAs($b)->postJson(route('admin.messages.react', $message), ['reaction' => 'like'])->assertOk();
        $this->postJson(route('admin.messages.react', $message), ['reaction' => 'love'])->assertOk();
        $this->assertSame(['love'], $message->reactions()->pluck('reaction')->all());
        $this->postJson(route('admin.messages.react', $message), ['reaction' => 'love'])->assertOk();
        $this->assertSame(0, $message->reactions()->count());
        $this->postJson(route('admin.messages.react', $message), ['reaction' => '<b>x</b>'])->assertStatus(422);
    }

    public function test_replies_stay_in_their_chat_and_hide_a_deleted_message(): void
    {
        [$a, $b] = [$this->user('member'), $this->user('member')];
        $chat = $this->group([$a, $b]);
        $message = $this->say($chat, $a, 'Secret plan');
        $elsewhere = $this->say($this->group([$a]), $a, 'Other chat');

        $this->actingAs($b)->postJson(route('admin.messages.store', $chat), ['body' => 'Yes', 'reply_to_id' => $message->id])->assertCreated();
        $this->postJson(route('admin.messages.store', $chat), ['body' => 'No', 'reply_to_id' => $elsewhere->id])->assertStatus(422);

        $message->delete();
        $reply = collect($this->getJson(route('admin.messages.poll', $chat))->json('messages'))->firstWhere('body', 'Yes')['reply'];
        $this->assertSame('Message deleted', $reply['text']);
    }

    public function test_forwarding_copies_text_and_file_without_tagging_anyone(): void
    {
        Storage::fake('local');
        [$a, $b, $c] = [$this->user('member'), $this->user('member', ['name' => 'Bina Roy']), $this->user('member')];
        $from = $this->group([$a, $b]);
        $to = $this->group([$a, $b], ['name' => 'Target']);
        $this->actingAs($a)->post(route('admin.messages.store', $from), [
            'body' => "@[Bina Roy](user:{$b->id}) look", 'file' => UploadedFile::fake()->image('plan.png'),
        ]);
        $original = $from->messages()->firstOrFail();
        $b->notifications()->delete();

        $this->postJson(route('admin.messages.forward', $original), ['channels' => [$to->id], 'users' => [$c->id]])
            ->assertCreated()->assertJson(['sent' => 2]);

        $copy = $to->messages()->firstOrFail();
        $this->assertTrue($copy->is_forwarded);
        $this->assertNotSame($original->attachment_path, $copy->attachment_path);
        Storage::disk('local')->assertExists($copy->attachment_path);
        $this->assertSame('message', $b->notifications()->firstOrFail()->data['kind'], 'A forward must not tag people again.');
        $this->assertSame(1, Channel::directBetween($a, $c)->messages()->count());

        // Deleting the original leaves the copy's file alone.
        $this->deleteJson(route('admin.messages.destroy', $original))->assertOk();
        Storage::disk('local')->assertExists($copy->attachment_path);
    }

    public function test_forwarding_checks_every_target_before_sending_anything(): void
    {
        [$a, $outsider] = [$this->user('member'), $this->user('member')];
        $mine = $this->group([$a]);
        $private = $this->group([$outsider], ['name' => 'Private']);
        $message = $this->say($mine, $a);

        $this->actingAs($a)->postJson(route('admin.messages.forward', $message), ['channels' => [$mine->id, $private->id]])->assertForbidden();
        $this->postJson(route('admin.messages.forward', $message), [])->assertStatus(422);
        $this->assertSame(1, $mine->messages()->count());
        $this->assertSame(0, $private->messages()->count());
    }

    public function test_outsiders_cannot_touch_a_message_or_a_group(): void
    {
        [$a, $outsider] = [$this->user('member'), $this->user('member')];
        $chat = $this->group([$a]);
        $message = $this->say($chat, $a);

        $this->actingAs($outsider);
        $this->getJson(route('admin.messages.poll', $chat))->assertForbidden();
        $this->postJson(route('admin.messages.react', $message), ['reaction' => 'like'])->assertForbidden();
        $this->postJson(route('admin.messages.pin', $message))->assertForbidden();
        $this->postJson(route('admin.messages.forward', $message), ['channels' => [$chat->id]])->assertForbidden();
        $this->post(route('admin.messages.channels.pin', $chat))->assertForbidden();
        $this->put(route('admin.messages.channels.update', $chat), ['name' => 'Taken'])->assertForbidden();
        $this->delete(route('admin.messages.channels.destroy', $chat))->assertForbidden();
        $this->delete(route('admin.messages.members.destroy', [$chat, $a]))->assertForbidden();
        $this->assertSame('Launch', $chat->fresh()->name);
    }

    public function test_pinned_messages_are_shared_and_pinned_chats_are_personal(): void
    {
        [$a, $b] = [$this->user('member'), $this->user('member')];
        $older = $this->group([$a, $b], ['name' => 'Older chat']);
        $newer = $this->group([$a, $b], ['name' => 'Newer chat']);
        $message = $this->say($older, $a, 'Keep this');
        $this->say($newer, $a);

        $this->actingAs($a)->postJson(route('admin.messages.pin', $message))->assertOk()->assertJson(['pinned' => true]);
        $this->actingAs($b)->getJson(route('admin.messages.poll', $older))->assertJsonPath('pinned.0.text', 'Keep this');

        $order = function () {
            $html = $this->getJson(route('admin.messages.list'))->json('html');

            return strpos($html, 'Older chat') < strpos($html, 'Newer chat');
        };
        $this->actingAs($a)->post(route('admin.messages.channels.pin', $older))->assertRedirect();
        $this->assertTrue($order(), 'A pinned the older chat, so it comes first for A.');
        $this->actingAs($b);
        $this->assertFalse($order(), "A's pin must not change B's list.");
    }

    public function test_group_owner_renames_adds_removes_and_deletes_but_members_can_only_leave(): void
    {
        [$owner, $member, $other] = [$this->user('member'), $this->user('member'), $this->user('member')];
        $chat = $this->group([$owner, $member]);
        $this->say($chat, $owner);

        $this->actingAs($member)->put(route('admin.messages.channels.update', $chat), ['name' => 'Mine'])->assertForbidden();
        $this->delete(route('admin.messages.members.destroy', [$chat, $owner]))->assertForbidden();
        $this->delete(route('admin.messages.channels.destroy', $chat))->assertForbidden();

        $this->actingAs($owner)->put(route('admin.messages.channels.update', $chat), ['name' => 'Renamed'])->assertRedirect();
        $this->assertSame('Renamed', $chat->fresh()->name);
        $this->post(route('admin.messages.members.store', $chat), ['members' => [$other->id]])->assertRedirect();
        $this->delete(route('admin.messages.members.destroy', [$chat, $other]))->assertRedirect();
        $this->assertFalse($chat->fresh()->canAccess($other));

        $this->actingAs($member)->delete(route('admin.messages.members.destroy', [$chat, $member]))->assertRedirect(route('admin.messages.index'));
        $this->assertFalse($chat->fresh()->canAccess($member));
        $this->actingAs($owner)->delete(route('admin.messages.members.destroy', [$chat, $owner]))->assertSessionHas('error');

        $this->delete(route('admin.messages.channels.destroy', $chat))->assertRedirect(route('admin.messages.index'));
        $this->assertSoftDeleted('channels', ['id' => $chat->id]);
        $this->assertSame(1, Message::query()->where('channel_id', $chat->id)->count(), 'Deleting a group keeps its messages.');
        $this->get(route('admin.messages.show', $chat))->assertNotFound();
        $this->get(route('admin.messages.index'))->assertOk()->assertDontSee('Renamed');
    }

    public function test_a_spaces_chat_board_and_members_always_change_together(): void
    {
        [$lead, $mate, $new] = [$this->user('board_director'), $this->user('member'), $this->user('member')];
        $space = Space::open(['name' => 'Den'], $lead, [$mate->id]);
        $chat = $space->channel;

        $this->actingAs($mate)->post(route('admin.messages.members.store', $chat), ['members' => [$new->id]])->assertForbidden();
        $this->delete(route('admin.messages.members.destroy', [$chat, $mate]))->assertForbidden(); // leave through the space

        $this->actingAs($lead)->post(route('admin.messages.members.store', $chat), ['members' => [$new->id]])->assertRedirect();
        $this->assertTrue($space->fresh()->hasMember($new) && $space->fresh()->board->hasMember($new) && $chat->fresh()->canAccess($new));

        $this->delete(route('admin.messages.members.destroy', [$chat, $new]))->assertRedirect();
        $this->assertFalse($space->fresh()->hasMember($new) || $space->fresh()->board->hasMember($new) || $chat->fresh()->canAccess($new));

        $this->put(route('admin.messages.channels.update', $chat), ['name' => 'New Den'])->assertRedirect();
        $this->assertSame('New Den', $space->fresh()->name);
        $this->delete(route('admin.messages.channels.destroy', $chat))->assertForbidden();
    }

    public function test_photos_open_inline_and_other_files_download(): void
    {
        Storage::fake('local');
        $a = $this->user('member');
        $chat = $this->group([$a]);
        $this->actingAs($a)->post(route('admin.messages.store', $chat), ['file' => UploadedFile::fake()->image('photo.png')]);
        $this->post(route('admin.messages.store', $chat), ['file' => UploadedFile::fake()->create('notes.pdf', 20, 'application/pdf')]);
        [$photo, $pdf] = $chat->messages()->orderBy('id')->get()->all();

        $response = $this->get(route('admin.messages.attachment', $photo))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringStartsWith('inline', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('attachment', (string) $this->get(route('admin.messages.attachment', $pdf))->headers->get('Content-Disposition'));
        $this->actingAs($this->user('member'))->get(route('admin.messages.attachment', $photo))->assertForbidden();
    }

    /** The chat inside a space once missed parts that chat.js needs, so it never loaded (1 Dec 2026). */
    public function test_a_space_has_exactly_the_same_chat_as_messages(): void
    {
        $lead = $this->user('board_director');
        $this->actingAs($lead)->post(route('admin.spaces.store'), ['name' => 'Same Chat'])->assertRedirect();
        $space = \Modules\Workspace\Models\Space::query()->where('name', 'Same Chat')->firstOrFail();
        $other = $this->user('member', ['name' => 'Forward Target']);

        $hooks = function (string $html): array {
            $this->assertSame(1, substr_count($html, 'id="chat"'));
            preg_match('#<div id="chat".*?</form>\s*<div data-drop#s', $html, $chat);
            preg_match('#<dialog id="forward".*?</dialog>#s', $html, $forward);
            $this->assertNotEmpty($chat);
            $this->assertNotEmpty($forward);
            preg_match_all('/\sdata-[a-z-]+/', $chat[0].$forward[0], $found);

            return collect($found[0])->map(fn ($h) => trim($h))->unique()->sort()->values()->all();
        };
        $messages = $this->get(route('admin.messages.show', $space->channel))->assertOk()->getContent();
        $inSpace = $this->get(route('admin.spaces.show', $space))->assertOk()->assertSee('Forward Target')->getContent();

        $this->assertSame($hooks($messages), $hooks($inSpace));
        foreach (['data-reactions', 'data-message', 'data-poll', 'data-send', 'data-compose-bar', 'data-send-button', 'data-jump-latest', 'data-forward-form'] as $hook) {
            $this->assertContains($hook, $hooks($inSpace));
        }
        $this->assertStringContainsString('data-poll="'.route('admin.messages.poll', $space->channel).'"', $inSpace);
    }
}
