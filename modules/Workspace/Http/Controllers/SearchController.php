<?php

namespace Modules\Workspace\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Modules\Publishing\Models\FeedPost;
use Modules\Workspace\Models\Channel;
use Modules\Workspace\Models\Message;
use Modules\Workspace\Models\Task;

/** Admin search across only what the signed-in user is allowed to see. */
class SearchController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $term = trim((string) $request->input('q'));
        $results = ['posts' => collect(), 'tasks' => collect(), 'messages' => collect(), 'meetings' => collect(), 'documents' => collect()];

        if (mb_strlen($term) >= 2) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';

            if ($user->can('posts.create') || $user->can('posts.approve')) {
                $results['posts'] = FeedPost::query()->where('body', 'like', $like)
                    ->when(! $user->can('posts.approve'), fn ($q) => $q->where('submitted_by', $user->id),
                        fn ($q) => $q->where('status', '!=', 'draft')->orWhere('submitted_by', $user->id))
                    ->latest('id')->limit(10)->get();
            }

            if ($user->can('tasks.use')) {
                $results['tasks'] = Task::query()->with('board')
                    ->whereHas('board', fn ($b) => $b->whereNull('archived_at')->whereHas('members', fn ($m) => $m->where('users.id', $user->id)))
                    ->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('description', 'like', $like))
                    ->latest('id')->limit(10)->get();
            }

            if ($user->can('meetings.use')) {
                $results['meetings'] = \Modules\Workspace\Models\Meeting::query()->visibleTo($user)
                    ->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('description', 'like', $like)->orWhere('minutes', 'like', $like))
                    ->orderByDesc('starts_at')->limit(10)->get();
            }

            if ($user->can('documents.use')) {
                $results['documents'] = \Modules\Workspace\Models\Document::query()->visibleTo($user)
                    ->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('description', 'like', $like))->orderBy('title')->limit(10)->get();
            }

            if ($user->can('messages.use')) {
                $channelIds = Channel::query()->accessibleTo($user)->pluck('id');
                $results['messages'] = Message::query()->with(['channel.members', 'user'])->whereIn('channel_id', $channelIds)
                    ->where('body', 'like', $like)->latest('id')->limit(10)->get();
            }
        }

        return view('workspace::search', ['term' => $term, 'results' => $results, 'user' => $user]);
    }
}
