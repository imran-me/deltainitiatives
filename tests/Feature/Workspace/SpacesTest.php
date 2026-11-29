<?php

namespace Tests\Feature\Workspace;

use Modules\Workspace\Models\Space;

class SpacesTest extends WorkspaceTestCase
{
    public function test_director_creates_a_space_with_its_own_chat_and_board(): void
    {
        $director = $this->user('board_director');
        $founder = $this->user('member', ['name' => 'Rafi Founder']);

        $this->actingAs($director)->post(route('admin.spaces.store'), [
            'name' => 'Board of Founders', 'description' => 'Strategy', 'color' => 'teal', 'members' => [$founder->id],
        ])->assertRedirect();

        $space = Space::query()->where('name', 'Board of Founders')->firstOrFail();
        $this->assertTrue($space->board->hasMember($founder));
        $this->assertTrue($space->channel->members()->where('users.id', $founder->id)->exists());
        $this->assertTrue((bool) $space->members()->where('users.id', $director->id)->first()->pivot->is_lead);
        $this->assertSame(1, $founder->notifications()->count());

        $this->actingAs($founder)->get(route('admin.spaces.show', $space))->assertOk()
            ->assertSee('Who is doing what')->assertSee('Rafi Founder')->assertSee('id="chat"', false);
    }

    public function test_members_cannot_create_and_outsiders_cannot_see(): void
    {
        $director = $this->user('board_director');
        $member = $this->user('member');
        $outsider = $this->user('member');

        $this->actingAs($member)->post(route('admin.spaces.store'), ['name' => 'Nope'])->assertForbidden();
        $space = Space::open(['name' => 'Founders'], $director, [$member->id]);

        $this->actingAs($outsider)->get(route('admin.spaces.show', $space))->assertForbidden();
        $this->actingAs($outsider)->get(route('admin.spaces.index'))->assertOk()->assertDontSee(route('admin.spaces.show', $space), false);
    }

    public function test_adding_and_removing_keeps_chat_and_board_in_step(): void
    {
        $director = $this->user('board_director');
        $new = $this->user('member');
        $space = Space::open(['name' => 'Founders'], $director, []);

        $this->actingAs($director)->post(route('admin.spaces.members.store', $space), ['user_id' => $new->id])->assertRedirect();
        $this->assertTrue($space->fresh()->board->hasMember($new));
        $this->assertTrue($space->fresh()->channel->members()->where('users.id', $new->id)->exists());

        $this->actingAs($director)->delete(route('admin.spaces.members.destroy', [$space, $new]))->assertRedirect();
        $this->assertFalse($space->fresh()->board->hasMember($new));
        $this->assertFalse($space->fresh()->channel->members()->where('users.id', $new->id)->exists());
    }
}
