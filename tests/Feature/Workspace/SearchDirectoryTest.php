<?php

namespace Tests\Feature\Workspace;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Publishing\Models\FeedPost;
use Modules\Workspace\Models\Board;
use Modules\Workspace\Models\Channel;
use Modules\Workspace\Models\Message;

class SearchDirectoryTest extends WorkspaceTestCase
{
    public function test_search_only_returns_what_the_user_may_see(): void
    {
        $director = $this->user('board_director');
        $member = $this->user('member');
        $outsider = $this->user('member');
        $board = Board::createWithDefaults(['name' => 'Zebra board'], $director);
        $board->members()->attach($member->id);
        $board->tasks()->create(['title' => 'Quokka budget', 'column_id' => $board->columns()->first()->id, 'position' => 0]);

        $dm = Channel::directBetween($director, $member);
        Message::query()->create(['channel_id' => $dm->id, 'user_id' => $director->id, 'body' => 'quokka secret plan']);
        FeedPost::query()->create(['body' => 'quokka draft by someone else', 'status' => 'pending', 'submitted_by' => $director->id]);

        $this->actingAs($member)->get(route('admin.search', ['q' => 'quokka']))->assertOk()
            ->assertSee('Quokka budget')->assertSee('quokka secret plan')->assertDontSee('quokka draft by someone else');
        $this->actingAs($outsider)->get(route('admin.search', ['q' => 'quokka']))->assertOk()
            ->assertDontSee('Quokka budget')->assertDontSee('quokka secret plan');
        $this->actingAs($director)->get(route('admin.search', ['q' => 'quokka']))->assertSee('quokka draft by someone else');
        $this->actingAs($member)->get(route('admin.search', ['q' => 'q']))->assertOk()->assertSee('at least two');
    }

    public function test_directory_card_photo_phone_presence_and_message_button(): void
    {
        Storage::fake('local');
        $me = $this->user('member', ['name' => 'Asha Rahman']);
        $other = $this->user('member', ['name' => 'Bilal Khan', 'phone' => '+8801700000000', 'last_seen_at' => now()]);

        $this->actingAs($me)->put(route('admin.directory.update'), [
            'title' => 'Programme Lead', 'phone' => '+880 1711 000000', 'photo' => UploadedFile::fake()->image('me.jpg', 300, 300),
        ])->assertRedirect();
        $me->refresh();
        $this->assertSame('Programme Lead', $me->title);
        $this->assertTrue(Storage::exists($me->photo_path));

        $this->actingAs($other)->get(route('admin.directory.index'))->assertOk()
            ->assertSee('Asha Rahman')->assertSee('+880 1711 000000')->assertSee('Programme Lead')->assertSee('Message');
        $this->actingAs($other)->get(route('admin.directory.photo', $me))->assertOk();

        $this->actingAs($me)->get(route('admin.directory.index'))->assertSee('Online now')->assertSee('+8801700000000');
        $this->actingAs($me)->put(route('admin.directory.update'), ['phone' => 'abc'])->assertSessionHasErrors('phone');
    }

    public function test_directory_and_photos_are_closed_to_guests_and_sign_in_marks_presence(): void
    {
        $user = $this->user('member');
        $this->get(route('admin.directory.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.directory.photo', $user))->assertRedirect(route('admin.login'));

        $this->actingAs($user)->get(route('admin.dashboard'))->assertOk();
        $this->assertNotNull($user->fresh()->last_seen_at);
    }
}
