<?php

namespace Modules\Publishing\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Modules\Publishing\Models\FeedMedia;
use Modules\Publishing\Models\FeedPost;
use Modules\Publishing\Services\FeedPublisher;
use Modules\Publishing\Support\FeedUploads;
use Modules\Publishing\Support\FeedViewer;
use Modules\Users\Models\User;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** What approved members do on the public feed: post, add photos and videos, and set their public profile. */
class FeedMemberController extends Controller
{
    public function __construct(protected FeedUploads $uploads) {}

    /** Signs in and comes back to the feed. */
    public function signIn(Request $request): RedirectResponse
    {
        $feed = route($request->query('lang') === 'bn' ? 'bn.feed.index' : 'feed.index');

        if (FeedViewer::from($request)->user) {
            return redirect()->to($feed);
        }

        if ($user = $request->user()) {
            if ($user->is_active && $user->must_change_password) {
                return redirect()->route('admin.profile.edit');
            }
            // Signed in with an account that can no longer be used: start again.
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        redirect()->setIntendedUrl($feed);

        return redirect()->route('admin.login');
    }

    public function store(Request $request, FeedPublisher $publisher): JsonResponse
    {
        $viewer = $this->poster($request);

        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:2000', 'required_without_all:images,video'],
            'as' => ['nullable', Rule::in(['member', 'delta'])],
            'images' => ['nullable', 'array', 'max:4', 'prohibits:video'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'video' => ['nullable', 'uuid'],
            'video_size' => ['required_with:video', 'integer', 'min:1', 'max:'.FeedUploads::MAX_VIDEO],
        ], [
            'body.required_without_all' => 'Write something, or add a photo or video.',
            'images.max' => 'Add up to 4 photos.',
        ]);

        $asDelta = ($data['as'] ?? 'member') === 'delta';
        abort_if($asDelta && ! $viewer->canModerate(), 403);

        $saved = [];

        try {
            $post = DB::transaction(function () use ($request, $data, $viewer, $asDelta, &$saved) {
                $post = FeedPost::query()->create([
                    'body' => trim((string) ($data['body'] ?? '')), 'submitted_by' => $viewer->user->id,
                    'as_member' => ! $asDelta, 'status' => 'draft', 'is_published' => false, 'is_demo' => false,
                ]);
                $folder = 'feed-media/'.$post->id;

                foreach ($request->file('images', []) as $file) {
                    $saved[] = $this->uploads->image($file, $folder);
                }
                if (! empty($data['video'])) {
                    $saved[] = $this->uploads->video($viewer->user, $data['video'], (int) $data['video_size'], $folder);
                }
                foreach ($saved as $i => $media) {
                    FeedMedia::query()->create($media + ['feed_post_id' => $post->id, 'sort_order' => $i]);
                }

                return $post;
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete(array_column($saved, 'path')); // nothing is left behind if saving fails

            throw $e;
        }

        audit('post.created', $post, 'Wrote a post on the feed');

        if (! $viewer->canModerate()) {
            $publisher->submit($post, $viewer->user);

            return response()->json(['status' => 'pending'], 201);
        }

        $publisher->publish($post, $viewer->user);
        audit('post.published', $post, 'Published a feed post (approver)');

        return response()->json(['status' => 'published', 'html' => FeedController::postHtml($post, $viewer)], 201);
    }

    public function piece(Request $request): JsonResponse
    {
        $viewer = $this->poster($request);
        $data = $request->validate([
            'token' => ['required', 'uuid'],
            'offset' => ['required', 'integer', 'min:0', 'max:'.FeedUploads::MAX_VIDEO],
            'piece' => ['required', 'file', 'max:'.intdiv(FeedUploads::MAX_PIECE, 1024)],
        ]);

        return response()->json(['received' => $this->uploads->piece($viewer->user, $data['token'], (int) $data['offset'], $request->file('piece'))]);
    }

    public function discard(Request $request): JsonResponse
    {
        $viewer = $this->poster($request);
        $this->uploads->discard($viewer->user, $request->validate(['token' => ['required', 'uuid']])['token']);

        return response()->json(['ok' => true]);
    }

    /** The author deletes their own post. */
    public function destroy(Request $request, FeedPost $post): JsonResponse
    {
        abort_unless(FeedViewer::from($request)->owns($post), 403);
        $id = $post->id;
        $post->delete();
        Cache::forget('feed.latest');
        audit('post.deleted', null, 'Deleted their own feed post', ['post' => $id]);

        return response()->json(['ok' => true]);
    }

    /** A moderator takes a post off the feed. Nothing is deleted: it can be published again in the admin. */
    public function hide(Request $request, FeedPost $post): JsonResponse
    {
        abort_unless(FeedViewer::from($request)->canModerate(), 403);
        $post->update(['is_published' => false]);
        Cache::forget('feed.latest');
        audit('post.hidden', $post, 'Took a post off the feed');

        return response()->json(['ok' => true]);
    }

    /** Photos and videos: public with a public post; before that, only its author and reviewers. */
    public function media(Request $request, FeedMedia $media): BinaryFileResponse
    {
        $post = $media->post;
        $public = $post->isPublic();

        if (! $public) {
            $viewer = FeedViewer::from($request);
            abort_unless($viewer->canModerate() || ($viewer->user && (int) $post->submitted_by === (int) $viewer->user->id), 404);
        }

        abort_unless(Storage::disk('local')->exists($media->path), 404);

        return response()->file(Storage::disk('local')->path($media->path), [
            'Content-Type' => $media->mime,
            'Cache-Control' => $public ? 'private, max-age=3600' : 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** The photo and headline shown on the public feed. Separate from the private staff profile. */
    public function profile(Request $request): JsonResponse
    {
        $user = FeedViewer::from($request)->user;
        abort_unless($user !== null, 403);

        $data = $request->validate([
            'headline' => ['nullable', 'string', 'max:120'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'remove_photo' => ['nullable', 'boolean'],
        ]);

        $old = $user->public_photo_path;
        $values = ['public_headline' => trim((string) ($data['headline'] ?? '')) ?: null];

        if ($request->hasFile('photo')) {
            $values['public_photo_path'] = $this->uploads->image($request->file('photo'), 'feed-people/'.$user->id, 400, true)['path'];
        } elseif ($request->boolean('remove_photo')) {
            $values['public_photo_path'] = null;
        }

        $user->forceFill($values)->save();
        if ($old && array_key_exists('public_photo_path', $values)) {
            Storage::disk('local')->delete($old);
        }

        return response()->json(['ok' => true, 'photo' => $user->publicPhotoUrl(), 'headline' => $user->public_headline]);
    }

    public function photo(User $user): BinaryFileResponse
    {
        abort_unless($user->public_photo_path && Storage::disk('local')->exists($user->public_photo_path), 404);

        return response()->file(Storage::disk('local')->path($user->public_photo_path), [
            'Content-Type' => str_ends_with($user->public_photo_path, '.webp') ? 'image/webp' : 'image/jpeg',
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    protected function poster(Request $request): FeedViewer
    {
        $viewer = FeedViewer::from($request);
        abort_unless($viewer->canPost(), 403, 'Only approved members can post.');

        return $viewer;
    }
}
