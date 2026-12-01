<?php

namespace Modules\Publishing\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Modules\Publishing\Http\Requests\FeedCommentRequest;
use Modules\Publishing\Models\FeedComment;
use Modules\Publishing\Models\FeedPost;
use Modules\Publishing\Support\FeedViewer;
use Modules\Workspace\Services\Notifier;

/**
 * Feed comments. Approved members comment under their own name straight away; visitors can
 * still comment, and a moderator checks those first. Replies are one level deep.
 */
class FeedCommentController extends Controller
{
    public function __construct(protected Notifier $notifier) {}

    /** More comments, as an HTML fragment. */
    public function index(Request $request, FeedPost $post): View
    {
        abort_unless($post->isPublic(), 404);
        $viewer = FeedViewer::from($request);
        $sort = $request->query('sort') === 'new' ? 'new' : 'top';

        return view('publishing::feed.comments', [
            'post' => $post, 'viewer' => $viewer, 'sort' => $sort,
            'comments' => $post->threads($viewer, $sort)->paginate(10)->withQueryString(),
        ]);
    }

    /** A visitor's comment: name needed, spam checks, and held until a moderator approves it. */
    public function guest(FeedCommentRequest $request, FeedPost $post): RedirectResponse
    {
        abort_unless($post->isPublic(), 404);
        $data = $request->payload();

        FeedComment::query()->create([
            'feed_post_id' => $post->id, 'name' => trim($data['name']), 'body' => trim($data['body']),
            'status' => 'pending', 'visitor' => FeedViewer::from($request)->key,
        ]);

        return redirect()->to(localized_route('feed.index').'#post-'.$post->id)
            ->with('success', app()->getLocale() === 'bn'
                ? 'ধন্যবাদ। মডারেটর অনুমোদনের পর আপনার মন্তব্য দেখা যাবে।'
                : 'Thank you. Your comment will appear after a moderator approves it.');
    }

    /** A member's comment or reply. */
    public function store(Request $request, FeedPost $post): JsonResponse
    {
        abort_unless($post->isPublic(), 404);
        $viewer = $this->member($request);
        $data = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
            'parent_id' => ['nullable', 'integer'],
        ]);

        $replyTo = empty($data['parent_id']) ? null : FeedComment::query()->where('feed_post_id', $post->id)
            ->where('status', 'approved')->whereNull('removed_at')->findOrFail($data['parent_id']);

        $comment = FeedComment::query()->create([
            'feed_post_id' => $post->id, 'user_id' => $viewer->user->id, 'name' => mb_substr($viewer->user->name, 0, 80),
            'body' => trim($data['body']), 'status' => 'approved', 'visitor' => $viewer->key,
            'parent_id' => $replyTo?->parent_id ?? $replyTo?->id, // replying to a reply stays in the same thread
        ]);

        $this->tell($post, $comment, $replyTo, $viewer);

        return response()->json([
            'html' => $this->html($comment, $viewer), 'parent' => $comment->parent_id, 'count' => $post->commentCount(),
        ], 201);
    }

    public function update(Request $request, FeedComment $comment): JsonResponse
    {
        $viewer = $this->member($request);
        $this->assertOpen($comment);
        abort_unless($viewer->owns($comment), 403);

        $body = trim($request->validate(['body' => ['required', 'string', 'max:1000']])['body']);
        if ($body !== $comment->body) {
            $comment->update(['body' => $body, 'edited_at' => now()]);
        }

        return response()->json(['html' => $this->html($comment->fresh(), $viewer)]);
    }

    /** The author removes their own comment; a moderator can hide any. Other people's replies stay. */
    public function destroy(Request $request, FeedComment $comment): JsonResponse
    {
        $viewer = $this->member($request);
        $this->assertOpen($comment);
        $post = $comment->post;
        $own = $viewer->owns($comment);
        abort_unless($own || $viewer->canModerate(), 403);

        $hasReplies = $comment->replies()->exists();
        if ($hasReplies) {
            $comment->update(['removed_at' => now()] + ($own ? ['body' => ''] : []));
        } elseif ($own) {
            $comment->delete();
        } else {
            $comment->update(['status' => 'rejected']); // kept for the moderators
        }

        if (! $own) {
            audit('comment.hidden', $comment, 'Hid a feed comment');
        }

        return response()->json([
            'html' => $hasReplies ? $this->html($comment->fresh(), $viewer) : null, 'count' => $post->commentCount(),
        ]);
    }

    public function like(Request $request, FeedComment $comment): JsonResponse
    {
        $this->assertOpen($comment);
        $key = FeedViewer::from($request)->key;
        $mine = $comment->likes()->where('visitor', $key)->first();

        if ($mine) {
            $mine->delete();
        } else {
            try {
                $comment->likes()->create(['visitor' => $key]);
            } catch (QueryException) {
                // Double tap: the unique index already holds this like.
            }
        }

        return response()->json(['liked' => ! $mine, 'count' => $comment->likes()->count()]);
    }

    protected function html(FeedComment $comment, FeedViewer $viewer): string
    {
        $comment = FeedComment::query()->whereKey($comment->id)->forViewer($viewer)->firstOrFail();

        return view('publishing::feed.comment', ['comment' => $comment, 'post' => $comment->post, 'viewer' => $viewer])->render();
    }

    protected function member(Request $request): FeedViewer
    {
        $viewer = FeedViewer::from($request);
        abort_unless($viewer->user !== null, 403, 'Please sign in to comment.');

        return $viewer;
    }

    protected function assertOpen(FeedComment $comment): void
    {
        abort_unless($comment->status === 'approved' && ! $comment->removed_at && $comment->post?->isPublic(), 404);
    }

    /** Tells the person replied to, then the post's author, once each and never themselves. */
    protected function tell(FeedPost $post, FeedComment $comment, ?FeedComment $replyTo, FeedViewer $viewer): void
    {
        $url = route('feed.index').'#post-'.$post->id;
        $told = [$viewer->user->id];

        foreach ([[$replyTo?->user, 'replied to your comment'], [$post->as_member ? $post->submitter : null, 'commented on your post']] as [$person, $what]) {
            if ($person && $person->is_active && ! in_array($person->id, $told, true)) {
                $told[] = $person->id;
                $this->notifier->send($person, 'post', $viewer->user->name.' '.$what, $comment->body, $url);
            }
        }
    }
}
