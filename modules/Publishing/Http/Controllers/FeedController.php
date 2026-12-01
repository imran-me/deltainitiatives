<?php

namespace Modules\Publishing\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Routing\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\Publishing\Models\FeedAnnouncement;
use Modules\Publishing\Models\FeedPost;
use Modules\Publishing\Support\FeedViewer;

class FeedController extends Controller
{
    public const PER_PAGE = 5;

    public function index(Request $request): View
    {
        return $this->page($request, 'publishing::feed.index');
    }

    public function indexBn(Request $request): View
    {
        return $this->page($request, 'publishing::feed.bn');
    }

    protected function page(Request $request, string $view): View
    {
        $viewer = FeedViewer::from($request);
        $posts = self::forViewer(FeedPost::query()->visible()->real(), $viewer)
            ->orderByDesc('published_at')->orderByDesc('id')
            ->paginate(self::PER_PAGE);

        // Infinite scroll asks for the next page as an HTML fragment.
        if ($request->boolean('partial') || $request->ajax()) {
            return view('publishing::feed.page', ['posts' => $posts, 'viewer' => $viewer]);
        }

        return view($view, [
            'posts' => $posts, 'viewer' => $viewer,
            'announcements' => FeedAnnouncement::current(app()->getLocale()),
        ]);
    }

    /** Loads what a post card shows, including this viewer's own reactions. */
    protected static function forViewer(Builder $query, FeedViewer $viewer): Builder
    {
        return $query->with(['media', 'submitter', 'reactions' => fn ($q) => $q->where('visitor', $viewer->key)]);
    }

    /** One post card, for a post that was just published. */
    public static function postHtml(FeedPost $post, FeedViewer $viewer): string
    {
        $post = self::forViewer(FeedPost::query()->whereKey($post->id), $viewer)->firstOrFail();

        return view('publishing::partials.post', ['post' => $post, 'viewer' => $viewer])->render();
    }

    public function react(Request $request, FeedPost $post): JsonResponse
    {
        abort_unless($post->isPublic(), 404);

        $data = $request->validate(['type' => ['required', Rule::in(array_keys(FeedPost::REACTIONS))]]);
        $visitor = FeedViewer::from($request)->key;

        $existing = $post->reactions()->where('type', $data['type'])->where('visitor', $visitor)->first();

        if ($existing) {
            $existing->delete();
            $reacted = false;
        } else {
            try {
                $post->reactions()->create(['type' => $data['type'], 'visitor' => $visitor]);
            } catch (QueryException) {
                // Double click: the unique index already holds this reaction.
            }
            $reacted = true;
        }

        return response()->json(['reacted' => $reacted, 'counts' => $post->reactionCounts()]);
    }

    public function latest(): JsonResponse
    {
        $latest = Cache::remember('feed.latest', 300, fn () => FeedPost::query()->visible()->real()->max('published_at'));

        return response()->json(['latest' => $latest ? \Illuminate\Support\Carbon::parse($latest)->toIso8601String() : null]);
    }
}
