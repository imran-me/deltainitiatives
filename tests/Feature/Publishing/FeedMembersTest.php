<?php

namespace Tests\Feature\Publishing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\CMS\Models\TextOverride;
use Modules\CMS\Support\TextOverrides;
use Modules\Publishing\Models\FeedAnnouncement;
use Modules\Publishing\Models\FeedComment;
use Modules\Publishing\Models\FeedMedia;
use Modules\Publishing\Models\FeedPost;
use Modules\Publishing\Support\FeedUploads;
use Modules\Users\Models\User;
use Tests\TestCase;

class FeedMembersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    protected function post_(array $attrs = []): FeedPost
    {
        return FeedPost::query()->create($attrs + [
            'body' => 'A public update.', 'status' => 'approved', 'published_at' => now()->subHour(), 'is_published' => true, 'is_demo' => false,
        ]);
    }

    protected function person(string $role, array $attrs = []): User
    {
        return User::factory()->role($role)->create($attrs)->fresh();
    }

    /** A tiny real MP4 header, enough for the file check. */
    protected function mp4(int $extra = 0): string
    {
        return "\x00\x00\x00\x20ftypisom\x00\x00\x02\x00isomiso2avc1mp41".str_repeat("\x00", 64 + $extra);
    }

    protected function upload(string $token, string $bytes, int $offset = 0)
    {
        return $this->postJson(route('feed.uploads'), [
            'token' => $token, 'offset' => $offset, 'piece' => UploadedFile::fake()->createWithContent('piece.bin', $bytes),
        ]);
    }

    /* ---------- The page ---------- */

    public function test_visitors_see_how_to_join_and_members_see_the_post_box(): void
    {
        $this->get('/feed')->assertOk()
            ->assertSee('Want to join us?')->assertSee(route('admin.register', ['join' => 'feed']), false)
            ->assertSee(route('feed.sign-in'), false)->assertDontSee('data-composer', false)->assertDontSee('data-profile', false);
        $this->get(route('admin.register', ['join' => 'feed']))->assertOk()->assertSee('value="feed_member" selected', false);
        $this->get(route('admin.register'))->assertOk()->assertSee('value="member" selected', false);

        $this->actingAs($this->person('feed_member'));
        $this->get('/feed')->assertOk()->assertSee('data-composer', false)->assertSee('after an admin approves it')
            ->assertDontSee('Want to join us?')->assertDontSee('As Delta');

        $this->actingAs($this->person('board_director'));
        $this->get('/feed')->assertOk()->assertSee('As Delta')->assertDontSee('after an admin approves it');

        $this->actingAs($this->person('reviewer')); // may comment, not post
        $this->get('/feed')->assertOk()->assertSee('ask an admin for posting access')->assertDontSee('data-composer', false);
    }

    public function test_announcements_show_only_when_current_and_written_in_that_language(): void
    {
        $this->get('/feed')->assertSee('EON is a Top 20 finalist')->assertSee('Ideas from our founder');
        $this->get('/bn/feed')->assertDontSee('EON is a Top 20 finalist');
        app()->setLocale('en');

        FeedAnnouncement::query()->where('link_url', '/impact/eon')->update(['ends_at' => now()->subMinute()]);
        FeedAnnouncement::query()->create(['title' => 'Later on', 'is_published' => true, 'starts_at' => now()->addDay()]);
        FeedAnnouncement::query()->create(['title' => 'Bad link', 'is_published' => true, 'link_url' => 'javascript:alert(1)', 'link_label' => 'Go']);
        $this->get('/feed')->assertDontSee('EON is a Top 20 finalist')->assertDontSee('Later on')
            ->assertSee('Bad link')->assertDontSee('javascript:alert', false);

        $this->actingAsRole('editor');
        $this->get(route('admin.resources.index', 'feed-announcements'))->assertOk()->assertSee('Bad link');
        $this->get(route('admin.resources.create', 'feed-announcements'))->assertOk();
    }

    /* ---------- Feed Member: only the feed ---------- */

    public function test_a_feed_member_cannot_open_anything_for_staff(): void
    {
        $member = $this->person('feed_member');
        $staff = $this->person('board_director', ['name' => 'Staff Person']);
        $this->actingAs($member);

        $this->get(route('admin.dashboard'))->assertRedirect(route('feed.index'));
        foreach (['admin.directory.index', 'admin.messages.index', 'admin.spaces.index', 'admin.boards.index',
            'admin.meetings.index', 'admin.polls.index', 'admin.documents.index', 'admin.posts.queue', 'admin.users.index'] as $name) {
            $this->get(route($name))->assertForbidden();
        }
        $this->get(route('admin.directory.photo', $staff))->assertForbidden();
        foreach (['feed-posts', 'feed-comments', 'feed-announcements', 'founder-ideas'] as $list) {
            $this->assertContains($this->get(route('admin.resources.index', $list))->getStatusCode(), [403, 404]);
        }
        $this->get(route('admin.search', ['q' => 'Staff']))->assertOk()->assertDontSee('Staff Person');

        $this->actingAs($staff);
        $this->get(route('admin.directory.index'))->assertOk()->assertSee('Staff Person')->assertDontSee($member->name);
    }

    public function test_signing_in_takes_each_person_to_the_right_place(): void
    {
        $member = $this->person('feed_member', ['email' => 'fm@example.test']);
        $login = ['email' => 'fm@example.test', 'password' => 'Password-123'];

        $this->get(route('feed.sign-in'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.login.store'), $login)->assertRedirect(route('feed.index'));
        $this->get(route('admin.login'))->assertRedirect(route('feed.index'));
        $this->get(route('feed.sign-in'))->assertRedirect(route('feed.index'));
        $this->post(route('admin.logout'));

        // An admin page they tried to open first is not where they end up.
        $this->get(route('admin.messages.index'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.login.store'), $login)->assertRedirect(route('feed.index'));
        $this->post(route('admin.logout'));

        $member->forceFill(['must_change_password' => true])->save();
        $this->post(route('admin.login.store'), $login)->assertRedirect(route('admin.profile.edit'));
        $this->post(route('admin.logout'));

        $this->person('admin', ['email' => 'boss@example.test']);
        $this->get(route('feed.sign-in'));
        $this->post(route('admin.login.store'), ['email' => 'boss@example.test', 'password' => 'Password-123'])->assertRedirect(route('feed.index'));
    }

    public function test_accounts_that_cannot_be_used_are_only_visitors_on_the_feed(): void
    {
        $post = $this->post_();
        foreach ([['is_active' => false], ['must_change_password' => true], ['approval_status' => 'pending'], ['approval_status' => 'rejected']] as $state) {
            $user = $this->person('board_director');
            $user->forceFill($state)->save();
            $this->actingAs($user->fresh());

            $this->get('/feed')->assertOk()->assertSee('Want to join us?')->assertDontSee('data-composer', false);
            $this->postJson(route('feed.store'), ['body' => 'No'])->assertForbidden();
            $this->postJson(route('feed.comments.store', $post), ['body' => 'No'])->assertForbidden();
            $this->postJson(route('feed.hide', $post))->assertForbidden();
            $this->postJson(route('feed.profile'), ['headline' => 'No'])->assertForbidden();
            $this->upload((string) Str::uuid(), 'x')->assertForbidden();
        }
        $this->assertTrue($post->fresh()->is_published);
        $this->assertSame(0, FeedComment::query()->count());
    }

    /* ---------- Posting ---------- */

    public function test_a_members_post_waits_for_approval_and_an_approvers_goes_live(): void
    {
        $approver = $this->person('board_director', ['name' => 'Approver Person']);
        $member = $this->person('feed_member', ['name' => 'Member Person']);

        $this->actingAs($member);
        $this->postJson(route('feed.store'), ['body' => 'From a member'])->assertCreated()->assertExactJson(['status' => 'pending']);
        $post = FeedPost::query()->where('body', 'From a member')->sole();
        $this->assertSame(['pending', false, true], [$post->status, $post->is_published, $post->as_member]);
        $this->get('/feed')->assertDontSee('From a member');
        $this->assertSame(1, $approver->notifications()->count());
        $this->postJson(route('feed.react', $post), ['type' => 'like'])->assertNotFound();
        $this->postJson(route('feed.store'), ['body' => 'As Delta', 'as' => 'delta'])->assertForbidden();
        $this->postJson(route('feed.store'), ['body' => '   '])->assertStatus(422);

        $this->actingAs($approver);
        $this->get(route('admin.posts.queue'))->assertOk()->assertSee('From a member');
        $this->post(route('admin.posts.approve', $post))->assertRedirect();
        $this->get('/feed')->assertSee('From a member')->assertSee('Member Person');

        $this->postJson(route('feed.store'), ['body' => 'My own words'])->assertCreated()->assertJson(['status' => 'published']);
        $this->postJson(route('feed.store'), ['body' => 'Delta speaking', 'as' => 'delta'])->assertCreated();
        $this->assertFalse(FeedPost::query()->where('body', 'Delta speaking')->sole()->as_member);

        auth()->logout();
        $this->postJson(route('feed.store'), ['body' => 'Visitor'])->assertForbidden();
        $this->assertFalse(FeedPost::query()->where('body', 'Visitor')->exists());
    }

    public function test_older_team_posts_never_show_the_writers_name(): void
    {
        $writer = $this->person('member', ['name' => 'Quiet Writer', 'public_headline' => 'Hidden headline']);
        $this->post_(['body' => 'Written in the admin', 'submitted_by' => $writer->id]);
        $this->get('/feed')->assertSee('Written in the admin')->assertDontSee('Quiet Writer')->assertDontSee('Hidden headline');
    }

    public function test_photos_lose_their_hidden_data_and_stay_private_until_approval(): void
    {
        // A JPEG with a hidden comment, standing in for a GPS position.
        $canvas = imagecreatetruecolor(2600, 1300);
        ob_start();
        imagejpeg($canvas, null, 60);
        $jpeg = (string) ob_get_clean();
        $secret = 'GPS 23.8103N 90.4125E';
        $jpeg = substr($jpeg, 0, 2)."\xFF\xFE".pack('n', strlen($secret) + 2).$secret.substr($jpeg, 2);
        $photo = fn () => UploadedFile::fake()->createWithContent('photo.jpg', $jpeg);

        $member = $this->person('feed_member');
        $this->actingAs($member);
        $this->post(route('feed.store'), ['images' => [$photo(), $photo()]], ['Accept' => 'application/json'])->assertCreated();

        $media = FeedMedia::query()->firstOrFail();
        $this->assertSame([2048, 1024], [$media->width, $media->height]);
        $this->assertStringNotContainsString($secret, Storage::disk('local')->get($media->path));
        $this->get($media->url())->assertOk()->assertHeader('Content-Type', $media->mime)->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($this->person('feed_member'));
        $this->get($media->url())->assertNotFound();
        $this->actingAs($this->person('board_director'));
        $this->get($media->url())->assertOk();
        $this->get(route('admin.posts.queue'))->assertSee($media->url(), false);
        auth()->logout();
        $this->get($media->url())->assertNotFound();

        $media->post->update(['status' => 'approved', 'is_published' => true, 'published_at' => now()->subMinute()]);
        $this->get($media->url())->assertOk();
        $this->get('/feed')->assertSee('data-media="2"', false);

        // Taken off the feed: private again. Deleted: the files go too.
        $media->post->update(['is_published' => false]);
        $this->get($media->url())->assertNotFound();
        $paths = FeedMedia::query()->pluck('path');
        $media->post->delete();
        $paths->each(fn ($path) => Storage::disk('local')->assertMissing($path));
    }

    public function test_bad_files_are_refused_and_nothing_is_left_behind(): void
    {
        $this->actingAs($this->person('board_director'));
        $json = ['Accept' => 'application/json'];
        $svg = UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $php = UploadedFile::fake()->createWithContent('x.jpg', '<?php echo 1;');
        $ok = fn () => UploadedFile::fake()->image('ok.jpg', 40, 40);

        $before = FeedPost::query()->count();
        $this->post(route('feed.store'), ['images' => [$svg]], $json)->assertStatus(422);
        $this->post(route('feed.store'), ['images' => [$ok(), $php]], $json)->assertStatus(422);
        $this->post(route('feed.store'), ['images' => [$ok(), $ok(), $ok(), $ok(), $ok()]], $json)->assertStatus(422);
        $this->assertSame($before, FeedPost::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles('feed-media'));
    }

    public function test_videos_arrive_in_pieces_and_play_with_seeking(): void
    {
        $user = $this->person('board_director');
        $this->actingAs($user);
        $bytes = $this->mp4(3000);
        $token = (string) Str::uuid();

        $this->upload($token, substr($bytes, 0, 1000))->assertOk()->assertExactJson(['received' => 1000]);
        $this->upload($token, substr($bytes, 0, 1000))->assertOk()->assertExactJson(['received' => 1000]); // sent twice: not doubled
        $this->upload($token, 'zzz', 5000)->assertOk()->assertExactJson(['received' => 1000]); // out of order: ignored
        $this->postJson(route('feed.store'), ['video' => $token, 'video_size' => strlen($bytes)])->assertStatus(422); // unfinished
        $this->upload($token, substr($bytes, 1000), 1000)->assertOk()->assertExactJson(['received' => strlen($bytes)]);

        // Nobody else can use someone's upload.
        $this->actingAs($this->person('board_director'));
        $this->postJson(route('feed.store'), ['video' => $token, 'video_size' => strlen($bytes)])->assertStatus(422);

        $this->actingAs($user);
        $this->postJson(route('feed.store'), ['video' => $token, 'video_size' => strlen($bytes)])->assertCreated();
        $media = FeedMedia::query()->sole();
        $this->assertSame(['video', 'video/mp4', $bytes], [$media->type, $media->mime, Storage::disk('local')->get($media->path)]);
        $this->assertSame([], Storage::disk('local')->allFiles('feed-uploads'));

        auth()->logout();
        $this->get('/feed')->assertSee('<video src="'.$media->url(), false);
        $this->get($media->url(), ['Range' => 'bytes=0-99'])->assertStatus(206)->assertHeader('Content-Range', 'bytes 0-99/'.strlen($bytes));
    }

    public function test_video_rules(): void
    {
        $this->actingAs($this->person('board_director'));
        $token = (string) Str::uuid();
        $fake = '<html><script>alert(1)</script></html>';
        $this->upload($token, $fake)->assertOk();
        $this->postJson(route('feed.store'), ['video' => $token, 'video_size' => strlen($fake)])->assertStatus(422);
        $this->assertSame(0, FeedMedia::query()->count());

        $this->upload('../../evil', 'x')->assertStatus(422);
        $this->upload((string) Str::uuid(), str_repeat('x', FeedUploads::MAX_PIECE + 2048))->assertStatus(422);
        $this->postJson(route('feed.store'), ['video' => (string) Str::uuid(), 'video_size' => FeedUploads::MAX_VIDEO + 1])->assertStatus(422);

        $tokens = [(string) Str::uuid(), (string) Str::uuid(), (string) Str::uuid()];
        foreach ($tokens as $t) {
            $this->upload($t, 'abc')->assertOk();
        }
        $this->upload((string) Str::uuid(), 'abc')->assertStatus(422); // 3 unfinished at most
        $this->deleteJson(route('feed.uploads.discard'), ['token' => $tokens[0]])->assertOk();
        $this->upload((string) Str::uuid(), 'abc')->assertOk();

        $this->assertSame(0, FeedUploads::prune());
        foreach (Storage::disk('local')->allFiles('feed-uploads') as $file) {
            touch(Storage::disk('local')->path($file), now()->subDays(2)->getTimestamp());
        }
        clearstatcache();
        $this->assertSame(3, FeedUploads::prune());
    }

    public function test_only_the_author_deletes_and_only_a_moderator_hides(): void
    {
        $author = $this->person('feed_member');
        $post = $this->post_(['submitted_by' => $author->id, 'as_member' => true]);
        $team = $this->post_(['submitted_by' => $author->id]); // posted as Delta: not theirs to delete

        $this->actingAs($this->person('feed_member'));
        $this->deleteJson(route('feed.destroy', $post))->assertForbidden();
        $this->postJson(route('feed.hide', $post))->assertForbidden();

        $this->actingAs($this->person('board_director'));
        $this->deleteJson(route('feed.destroy', $post))->assertForbidden();
        $this->postJson(route('feed.hide', $post))->assertOk();
        $this->assertFalse($post->fresh()->is_published); // kept, just not shown
        $this->get('/feed')->assertDontSee('post-'.$post->id.'"', false);

        $this->actingAs($author);
        $this->deleteJson(route('feed.destroy', $team))->assertForbidden();
        $this->deleteJson(route('feed.destroy', $post))->assertOk();
        $this->assertModelMissing($post);
    }

    /* ---------- Comments ---------- */

    public function test_members_comment_and_reply_in_one_level_threads(): void
    {
        $author = $this->person('feed_member', ['name' => 'Post Author']);
        $post = $this->post_(['submitted_by' => $author->id, 'as_member' => true]);
        $asha = $this->person('feed_member', ['name' => 'Asha Commenter']);

        $this->actingAs($asha);
        $first = $this->postJson(route('feed.comments.store', $post), ['body' => 'First comment'])->assertCreated()->assertJson(['count' => 1, 'parent' => null]);
        $this->assertStringContainsString('Asha Commenter', $first->json('html'));
        $top = FeedComment::query()->sole();
        $this->assertSame(1, $author->notifications()->count());

        $this->actingAs($author);
        $reply = $this->postJson(route('feed.comments.store', $post), ['body' => 'Thank you', 'parent_id' => $top->id])->assertCreated()->assertJson(['count' => 2, 'parent' => $top->id]);
        $this->assertStringContainsString('Author</span>', $reply->json('html'));
        $this->assertSame([1, 1], [$asha->notifications()->count(), $author->notifications()->count()]); // never told about your own

        // A reply to a reply stays in the same thread.
        $this->actingAs($asha);
        $replyId = FeedComment::query()->where('body', 'Thank you')->value('id');
        $this->postJson(route('feed.comments.store', $post), ['body' => 'Welcome', 'parent_id' => $replyId])->assertCreated()->assertJson(['parent' => $top->id]);
        $this->assertSame(2, $author->notifications()->count()); // once, not once as author and once as replier

        // Not onto another post's comment, a hidden post or an empty body.
        $other = $this->post_();
        $this->postJson(route('feed.comments.store', $other), ['body' => 'X', 'parent_id' => $top->id])->assertNotFound();
        $this->postJson(route('feed.comments.store', $this->post_(['status' => 'pending'])), ['body' => 'X'])->assertNotFound();
        $this->postJson(route('feed.comments.store', $post), ['body' => '  '])->assertStatus(422);

        auth()->logout();
        $this->get('/feed')->assertSeeInOrder(['First comment', 'Thank you', 'Welcome']);
        $this->postJson(route('feed.comments.store', $post), ['body' => 'Visitor'])->assertForbidden();
        $this->get(route('feed.comments', $this->post_(['status' => 'pending'])))->assertNotFound();
    }

    public function test_editing_and_removing_comments(): void
    {
        $post = $this->post_();
        $writer = $this->person('feed_member');
        $this->actingAs($writer);
        $this->postJson(route('feed.comments.store', $post), ['body' => 'Parent text']);
        $parent = FeedComment::query()->sole();

        $other = $this->person('feed_member');
        $this->actingAs($other);
        $this->postJson(route('feed.comments.store', $post), ['body' => 'Reply text', 'parent_id' => $parent->id]);
        $this->putJson(route('feed.comments.update', $parent), ['body' => 'Hacked'])->assertForbidden();
        $this->deleteJson(route('feed.comments.destroy', $parent))->assertForbidden();

        $moderator = $this->person('board_director');
        $this->actingAs($moderator);
        $this->putJson(route('feed.comments.update', $parent), ['body' => 'Put words in their mouth'])->assertForbidden();

        $this->actingAs($writer);
        $this->assertStringContainsString('edited', $this->putJson(route('feed.comments.update', $parent), ['body' => 'Better text'])->assertOk()->json('html'));
        $removed = $this->deleteJson(route('feed.comments.destroy', $parent))->assertOk()->assertJson(['count' => 1]);
        $this->assertStringContainsString('This comment was removed', $removed->json('html'));
        $this->assertStringContainsString('Reply text', $removed->json('html')); // the other person's reply stays
        $this->assertSame('', $parent->fresh()->body);
        $this->putJson(route('feed.comments.update', $parent), ['body' => 'Back again'])->assertNotFound();
        $this->postJson(route('feed.comments.like', $parent))->assertNotFound();

        $reply = FeedComment::query()->where('body', 'Reply text')->sole();
        $this->actingAs($moderator);
        $this->deleteJson(route('feed.comments.destroy', $reply))->assertOk();
        $this->assertSame('rejected', $reply->fresh()->status); // hidden, not deleted
        $this->get('/feed')->assertDontSee('Reply text')->assertDontSee('Better text');
    }

    public function test_likes_count_once_per_person_and_set_the_order(): void
    {
        $post = $this->post_();
        $older = FeedComment::query()->create(['feed_post_id' => $post->id, 'name' => 'A', 'body' => 'Older comment', 'status' => 'approved']);
        FeedComment::query()->create(['feed_post_id' => $post->id, 'name' => 'B', 'body' => 'Newer comment', 'status' => 'approved']);

        $this->postJson(route('feed.comments.like', $older))->assertOk()->assertExactJson(['liked' => true, 'count' => 1]);
        $this->get(route('feed.comments', [$post, 'sort' => 'top']))->assertSeeInOrder(['Older comment', 'Newer comment']);
        $this->get(route('feed.comments', [$post, 'sort' => 'new']))->assertSeeInOrder(['Newer comment', 'Older comment']);
        $this->postJson(route('feed.comments.like', $older))->assertExactJson(['liked' => false, 'count' => 0]);

        $user = $this->person('feed_member');
        foreach (['Phone', 'Laptop'] as $i => $device) { // the same person on two devices
            $this->actingAs($user)->postJson(route('feed.react', $post), ['type' => 'like'], ['User-Agent' => $device])
                ->assertOk()->assertJson(['counts' => ['like' => $i === 0 ? 1 : 0]]);
        }
    }

    public function test_more_comments_come_in_pages_and_hidden_ones_never_do(): void
    {
        $post = $this->post_();
        foreach (range(1, 12) as $i) {
            FeedComment::query()->create(['feed_post_id' => $post->id, 'name' => 'P', 'body' => "Comment no-{$i}.", 'status' => 'approved']);
        }
        $hidden = FeedComment::query()->create(['feed_post_id' => $post->id, 'name' => 'P', 'body' => 'Waiting comment', 'status' => 'pending']);
        FeedComment::query()->create(['feed_post_id' => $post->id, 'parent_id' => $hidden->id, 'name' => 'P', 'body' => 'Under a hidden one', 'status' => 'approved']);

        $this->assertSame(12, $post->commentCount());
        $this->get('/feed')->assertSee('Comment no-12.')->assertDontSee('Comment no-9.')->assertSee('data-more-comments', false)->assertDontSee('Waiting comment');
        $one = $this->get(route('feed.comments', [$post, 'sort' => 'new']))->assertOk()->assertSee('Comment no-3.')->assertDontSee('Comment no-2.')
            ->assertDontSee('Waiting comment')->assertDontSee('Under a hidden one');
        preg_match('/data-next="([^"]+)"/', $one->getContent(), $next);
        $this->get(html_entity_decode($next[1]))->assertOk()->assertSee('Comment no-2.')->assertSee('Comment no-1.')->assertSee('data-next=""', false);
    }

    /* ---------- Safety ---------- */

    public function test_what_people_write_is_escaped_and_only_https_style_links_are_made(): void
    {
        $bad = '<script>alert(1)</script> "><img src=x onerror=alert(2)> javascript:alert(3) https://example.com/a?b=1&c=2. See https://ok.test/"onmouseover="alert(4)';
        $html = (string) FeedPost::rich($bad);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringContainsString('href="https://example.com/a?b=1&amp;c=2" target="_blank" rel="nofollow ugc noopener noreferrer">', $html);
        $this->assertStringNotContainsString('href="javascript', $html);
        $this->assertSame(2, substr_count($html, '<a '));
        $this->assertDoesNotMatchRegularExpression('/<[^>]+\sonmouseover=/', $html);

        $user = $this->person('board_director', ['name' => '<b>Bold</b>', 'public_headline' => '"><script>x</script>']);
        $this->actingAs($user);
        $made = $this->postJson(route('feed.store'), ['body' => $bad])->assertCreated()->json('html');
        $this->assertStringNotContainsString('<script', $made);
        $this->assertStringNotContainsString('<b>Bold', $made);
        $this->assertStringNotContainsString('<script>x', $this->get('/feed')->getContent());
    }

    public function test_the_page_text_editor_never_stores_or_changes_what_people_write(): void
    {
        config(['cms.text_overrides' => true]);
        TextOverrides::flush();
        \Illuminate\Support\Facades\Cache::flush();
        $user = $this->person('feed_member', ['name' => 'Private Person', 'public_headline' => 'Headline words']);
        $post = $this->post_(['body' => 'Post words <!--/user--> tail', 'submitted_by' => $user->id, 'as_member' => true]);
        FeedComment::query()->create(['feed_post_id' => $post->id, 'user_id' => $user->id, 'name' => 'x', 'body' => 'Comment words', 'status' => 'approved']);

        $this->get('/feed')->assertOk()->assertSee('Private Person');
        $this->assertTrue(TextOverride::query()->where('original', 'Want to join us?')->exists()); // the site's own text still is
        foreach (['Private Person', 'Headline words', 'Post words', 'tail', 'Comment words'] as $words) {
            $this->assertFalse(TextOverride::query()->where('original', 'like', "%{$words}%")->exists(), $words);
        }
    }

    public function test_the_public_profile_is_chosen_and_the_staff_photo_stays_private(): void
    {
        $user = $this->person('board_director', ['name' => 'Two Photos', 'title' => 'Internal title', 'phone' => '0123', 'photo_path' => 'workspace/photos/private.jpg']);
        $this->post_(['submitted_by' => $user->id, 'as_member' => true]);
        $page = $this->get('/feed')->assertSee('Two Photos')->assertDontSee('Internal title')->assertDontSee('0123')->getContent();
        $this->assertStringNotContainsString('directory', $page);
        $this->assertStringNotContainsString('feed/people', $page);
        $this->get(route('feed.photo', $user))->assertNotFound();

        $this->actingAs($user);
        $this->post(route('feed.profile'), ['headline' => 'Public words', 'photo' => UploadedFile::fake()->image('me.jpg', 900, 600)], ['Accept' => 'application/json'])->assertOk();
        $user->refresh();
        $this->assertSame('workspace/photos/private.jpg', $user->photo_path);
        $path = $user->public_photo_path;
        $size = getimagesizefromstring(Storage::disk('local')->get($path));
        $this->assertSame([400, 400], [$size[0], $size[1]]);

        auth()->logout();
        $this->get('/feed')->assertSee('Public words')->assertSee($user->publicPhotoUrl());
        $this->get($user->publicPhotoUrl())->assertOk();

        $this->actingAs($user);
        $this->postJson(route('feed.profile'), ['headline' => 'Public words', 'remove_photo' => true])->assertOk();
        Storage::disk('local')->assertMissing($path);
        $this->get(route('feed.photo', $user))->assertNotFound();
        $this->postJson(route('feed.profile'), ['headline' => str_repeat('x', 121)])->assertStatus(422);
    }

    public function test_bangla_pieces_come_back_in_bangla(): void
    {
        $post = $this->post_();
        $this->actingAs($this->person('feed_member'));
        $html = $this->postJson(route('feed.comments.store', [$post, 'lang' => 'bn']), ['body' => 'মন্তব্য'])->assertCreated()->json('html');
        $this->assertStringContainsString('উত্তর', $html);
        $this->assertStringNotContainsString('>Reply<', $html);
    }
}
