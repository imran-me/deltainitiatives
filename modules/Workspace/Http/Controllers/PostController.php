<?php

namespace Modules\Workspace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Modules\Publishing\Models\FeedPost;
use Modules\Users\Models\User;
use Modules\Workspace\Services\Notifier;

/** Feed posts written by the team: draft -> pending -> approved | rejected. */
class PostController extends Controller
{
    public function __construct(protected Notifier $notifier) {}

    public function index(Request $request): View
    {
        $posts = FeedPost::query()->where('submitted_by', $request->user()->id)->latest('id')->paginate(20);

        return view('workspace::posts.index', ['posts' => $posts]);
    }

    public function create(): View
    {
        return view('workspace::posts.form', ['post' => new FeedPost]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $action = $request->validate(['action' => ['required', 'in:draft,submit,publish']])['action'];

        abort_if($action === 'publish' && ! $request->user()->can('posts.approve'), 403);

        $post = FeedPost::query()->create($data + [
            'submitted_by' => $request->user()->id,
            'status' => 'draft',
            'is_published' => false,
        ]);

        audit('post.created', $post, 'Created a feed post draft');

        return $this->transition($request, $post, $action);
    }

    public function edit(Request $request, FeedPost $post): View
    {
        $this->authorizeEdit($request, $post);

        return view('workspace::posts.form', ['post' => $post]);
    }

    public function update(Request $request, FeedPost $post): RedirectResponse
    {
        $this->authorizeEdit($request, $post);

        $action = $request->validate(['action' => ['required', 'in:draft,submit,publish']])['action'];
        abort_if($action === 'publish' && ! $request->user()->can('posts.approve'), 403);

        $post->update($this->validated($request));
        audit('post.updated', $post, 'Edited a feed post');

        return $this->transition($request, $post, $action);
    }

    public function submit(Request $request, FeedPost $post): RedirectResponse
    {
        $this->authorizeEdit($request, $post);

        return $this->transition($request, $post, 'submit');
    }

    public function destroy(Request $request, FeedPost $post): RedirectResponse
    {
        $this->authorizeEdit($request, $post);
        $post->delete();
        audit('post.deleted', null, 'Deleted a draft feed post', ['post' => $post->id]);

        return redirect()->route('admin.posts.index')->with('success', 'Draft deleted.');
    }

    public function queue(): View
    {
        return view('workspace::posts.queue', [
            'pending' => FeedPost::query()->where('status', 'pending')->with('submitter')->oldest('submitted_at')->get(),
            'recent' => FeedPost::query()->whereIn('status', ['approved', 'rejected'])->whereNotNull('approved_by')
                ->with(['submitter', 'approver'])->latest('approved_at')->limit(10)->get(),
        ]);
    }

    public function approve(Request $request, FeedPost $post): RedirectResponse
    {
        abort_unless($post->status === 'pending', 422, 'Only posts awaiting approval can be approved.');

        $this->publish($post, $request->user());
        audit('post.approved', $post, 'Approved a feed post', ['submitted_by' => $post->submitted_by]);

        if ($post->submitter) {
            $this->notifier->send($post->submitter, 'post', 'Your post was approved', $post->body, route('admin.posts.index'));
        }

        return back()->with('success', 'Post approved and published.');
    }

    public function reject(Request $request, FeedPost $post): RedirectResponse
    {
        abort_unless($post->status === 'pending', 422, 'Only posts awaiting approval can be rejected.');
        $data = $request->validate(['review_note' => ['required', 'string', 'max:1000']]);

        $post->update([
            'status' => 'rejected', 'review_note' => $data['review_note'],
            'approved_by' => $request->user()->id, 'approved_at' => now(), 'is_published' => false,
        ]);
        audit('post.rejected', $post, 'Rejected a feed post', ['note' => $data['review_note']]);

        if ($post->submitter) {
            $this->notifier->send($post->submitter, 'post', 'Your post needs changes', $data['review_note'], route('admin.posts.edit', $post));
        }

        return back()->with('success', 'Post sent back with your note.');
    }

    protected function transition(Request $request, FeedPost $post, string $action): RedirectResponse
    {
        if ($action === 'publish') {
            $this->publish($post, $request->user());
            audit('post.published', $post, 'Published a feed post (approver)');

            return redirect()->route('admin.posts.index')->with('success', 'Post published.');
        }

        if ($action === 'submit') {
            $post->update(['status' => 'pending', 'submitted_at' => now(), 'review_note' => null]);
            audit('post.submitted', $post, 'Submitted a feed post for approval');

            $approvers = User::query()->active()->withPermission('posts.approve')->get();
            $this->notifier->sendMany($approvers, 'post', 'Post awaiting approval', $request->user()->name.': '.$post->body, route('admin.posts.queue'), $request->user());

            return redirect()->route('admin.posts.index')->with('success', 'Submitted for approval.');
        }

        return redirect()->route('admin.posts.index')->with('success', 'Draft saved.');
    }

    protected function publish(FeedPost $post, User $by): void
    {
        $post->update([
            'status' => 'approved', 'is_published' => true, 'approved_by' => $by->id, 'approved_at' => now(),
            'published_at' => $post->published_at && $post->published_at->isFuture() ? $post->published_at : now(),
            'review_note' => null,
        ]);
        Cache::forget('feed.latest');
    }

    protected function authorizeEdit(Request $request, FeedPost $post): void
    {
        abort_unless($post->submitted_by === $request->user()->id, 403);
        abort_unless(in_array($post->status, ['draft', 'rejected'], true), 403, 'Only drafts and rejected posts can be changed.');
    }

    /** @return array<string, mixed> */
    protected function validated(Request $request): array
    {
        return $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'link_url' => ['nullable', 'url', 'max:500'],
            'link_title' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
