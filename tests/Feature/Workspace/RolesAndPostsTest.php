<?php

namespace Tests\Feature\Workspace;

use Modules\Core\Models\AuditLog;
use Modules\Publishing\Models\FeedPost;

class RolesAndPostsTest extends WorkspaceTestCase
{
    public function test_new_roles_and_permissions_are_configured(): void
    {
        $roles = config('users.roles');

        $this->assertEqualsCanonicalizing(
            ['dashboard.view', 'posts.create', 'posts.approve', 'messages.use', 'tasks.use', 'tasks.manage', 'meetings.use', 'meetings.manage', 'polls.vote', 'polls.manage', 'documents.use', 'documents.manage'],
            $roles['board_director']['permissions'],
        );
        $this->assertEqualsCanonicalizing(['dashboard.view', 'posts.create', 'messages.use', 'tasks.use', 'meetings.use', 'polls.vote', 'documents.use'], $roles['member']['permissions']);
        $this->assertContains('posts.approve', $roles['admin']['permissions']);
        $this->assertSame(['*'], $roles['super_admin']['permissions']);
    }

    public function test_members_and_directors_reach_the_dashboard_but_reviewers_cannot_use_the_workspace(): void
    {
        $this->actingAs($this->user('member'))->get('/admin')->assertOk();
        $this->actingAs($this->user('board_director'))->get('/admin')->assertOk();

        $reviewer = $this->user('reviewer');
        $this->actingAs($reviewer)->get(route('admin.messages.index'))->assertForbidden();
        $this->actingAs($reviewer)->get(route('admin.boards.index'))->assertForbidden();
        $this->actingAs($reviewer)->get(route('admin.posts.index'))->assertForbidden();
    }

    public function test_users_screen_filters_by_role_and_status(): void
    {
        $admin = $this->user('super_admin', ['name' => 'Root Person']);
        $this->user('member', ['name' => 'Active Member']);
        $this->user('member', ['name' => 'Gone Member', 'is_active' => false]);
        $this->user('board_director', ['name' => 'Director Dee']);

        $this->actingAs($admin)->get(route('admin.users.index', ['role' => 'member', 'status' => 'inactive']))
            ->assertOk()->assertSee('Gone Member')->assertDontSee('Active Member')->assertDontSee('Director Dee');
    }

    public function test_member_submits_a_post_and_it_stays_off_the_public_feed_until_approved(): void
    {
        FeedPost::query()->delete();
        $member = $this->user('member');
        $director = $this->user('board_director');

        $this->actingAs($member)->post(route('admin.posts.store'), ['body' => 'Hello from the team', 'action' => 'submit'])
            ->assertRedirect(route('admin.posts.index'));

        $post = FeedPost::query()->firstOrFail();
        $this->assertSame('pending', $post->status);
        $this->assertSame($member->id, $post->submitted_by);
        $this->get(route('feed.index'))->assertDontSee('Hello from the team');
        $this->assertTrue($director->notifications()->where('data', 'like', '%awaiting approval%')->exists());

        $this->actingAs($director)->get(route('admin.posts.queue'))->assertOk()->assertSee('Hello from the team');
        $this->actingAs($director)->post(route('admin.posts.approve', $post))->assertRedirect();

        $post->refresh();
        $this->assertSame('approved', $post->status);
        $this->assertSame($director->id, $post->approved_by);
        $this->assertNotNull($post->approved_at);
        $this->get(route('feed.index'))->assertSee('Hello from the team');
        $this->assertTrue($member->notifications()->where('data', 'like', '%was approved%')->exists());
        $this->assertTrue(AuditLog::query()->where('action', 'post.approved')->exists());
    }

    public function test_members_cannot_approve_or_open_the_queue_or_publish_directly(): void
    {
        $member = $this->user('member');
        $post = FeedPost::query()->create(['body' => 'x', 'status' => 'pending', 'submitted_by' => $member->id]);

        $this->actingAs($member)->get(route('admin.posts.queue'))->assertForbidden();
        $this->actingAs($member)->post(route('admin.posts.approve', $post))->assertForbidden();
        $this->actingAs($member)->post(route('admin.posts.store'), ['body' => 'sneaky', 'action' => 'publish'])->assertForbidden();
        $this->assertSame('pending', $post->fresh()->status);
    }

    public function test_rejection_needs_a_note_and_lets_the_author_resubmit(): void
    {
        $member = $this->user('member');
        $director = $this->user('board_director');
        $post = FeedPost::query()->create(['body' => 'Draft idea', 'status' => 'pending', 'submitted_by' => $member->id]);

        $this->actingAs($director)->post(route('admin.posts.reject', $post), [])->assertSessionHasErrors('review_note');
        $this->actingAs($director)->post(route('admin.posts.reject', $post), ['review_note' => 'Add a source'])->assertRedirect();

        $post->refresh();
        $this->assertSame('rejected', $post->status);
        $this->assertSame('Add a source', $post->review_note);
        $this->assertFalse(FeedPost::query()->visible()->whereKey($post->id)->exists());

        $this->actingAs($member)->get(route('admin.posts.edit', $post))->assertOk()->assertSee('Add a source');
        $this->actingAs($member)->post(route('admin.posts.submit', $post))->assertRedirect();
        $this->assertSame('pending', $post->fresh()->status);
    }

    public function test_authors_cannot_edit_other_peoples_or_pending_posts(): void
    {
        $a = $this->user('member');
        $b = $this->user('member');
        $post = FeedPost::query()->create(['body' => 'mine', 'status' => 'draft', 'submitted_by' => $a->id]);

        $this->actingAs($b)->get(route('admin.posts.edit', $post))->assertForbidden();
        $post->update(['status' => 'pending']);
        $this->actingAs($a)->put(route('admin.posts.update', $post), ['body' => 'changed', 'action' => 'draft'])->assertForbidden();
    }

    public function test_approvers_can_publish_directly(): void
    {
        $director = $this->user('board_director');
        $this->actingAs($director)->post(route('admin.posts.store'), ['body' => 'Board statement', 'action' => 'publish'])->assertRedirect();

        $this->assertTrue(FeedPost::query()->visible()->where('body', 'Board statement')->exists());
    }

    public function test_existing_public_posts_remain_visible_after_the_workflow_migration(): void
    {
        $this->assertGreaterThan(0, FeedPost::query()->visible()->count());
        $this->assertSame(0, FeedPost::query()->where('status', '!=', 'approved')->count());
    }

    public function test_my_posts_says_when_an_approved_post_was_taken_off_the_feed(): void
    {
        $director = $this->user('board_director');
        $post = \Modules\Publishing\Models\FeedPost::query()->create([
            'body' => 'Field day photos', 'status' => 'approved', 'submitted_by' => $director->id, 'is_published' => true, 'published_at' => now(),
        ]);

        $this->actingAs($director)->get(route('admin.posts.index'))->assertOk()->assertSee('Approved')->assertDontSee('Taken off the feed');
        $post->update(['is_published' => false]);
        $this->actingAs($director)->get(route('admin.posts.index'))->assertOk()->assertSee('Taken off the feed');
    }
}
