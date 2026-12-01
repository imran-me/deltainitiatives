<?php

namespace Modules\Workspace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Modules\Users\Models\User;
use Modules\Users\Services\ProfilePhotos;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Member directory: visible only to signed-in accounts (phone numbers and photos are never public). */
class DirectoryController extends Controller
{
    public function index(Request $request): View
    {
        $people = User::query()->active()->withPermission('dashboard.view')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$request->input('q').'%')->orWhere('title', 'like', '%'.$request->input('q').'%')))
            ->orderBy('name')->get();

        return view('workspace::directory.index', ['people' => $people]);
    }

    public function update(Request $request, ProfilePhotos $photos): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+()\\-\\s]*$/'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);
        $user = $request->user();

        $photos->staff($user, $request->file('photo'), $request->boolean('remove_photo'));
        $user->forceFill(['title' => $data['title'] ?? null, 'phone' => $data['phone'] ?? null])->save();
        audit('profile.card_updated', $user, 'Updated directory card');

        return back()->with('success', 'Your directory card is updated.');
    }

    public function photo(User $user): StreamedResponse
    {
        abort_unless($user->is_active && $user->photo_path && Storage::exists($user->photo_path), 404);

        return Storage::response($user->photo_path, null, ['Cache-Control' => 'private, max-age=604800', 'X-Content-Type-Options' => 'nosniff']);
    }
}
