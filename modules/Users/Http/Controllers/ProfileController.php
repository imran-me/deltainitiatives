<?php

namespace Modules\Users\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Modules\Users\Services\ProfilePhotos;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('users::profile', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $staff = $user->hasPermission('dashboard.view'); // title, phone and staff photo are only for staff

        $data = $request->validateWithBag('details', [
            'name' => ['required', 'string', 'max:120'],
            'title' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+()\-\s]*$/'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'current_password' => [Rule::requiredIf(fn () => mb_strtolower($request->input('email')) !== $user->email), 'nullable', 'current_password'],
        ]);

        $user->fill(['name' => $data['name'], 'email' => mb_strtolower($data['email'])]);

        // Only what the form sent: a missing field never clears what is saved.
        if ($staff) {
            foreach (['title', 'phone'] as $field) {
                if ($request->has($field)) {
                    $user->{$field} = $data[$field] ?? null;
                }
            }
        }

        $user->save();

        audit('user.profile_updated', $user, 'Updated own profile', app(\Modules\Core\Services\AuditLogger::class)->diff($user));

        return back()->with('success', 'Profile updated.');
    }

    /** The private staff photo. */
    public function photo(Request $request, ProfilePhotos $photos): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('dashboard.view'), 403);

        $request->validateWithBag('staffPhoto', [
            'photo' => ['required_without:remove_photo', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'remove_photo' => ['nullable', 'boolean'],
        ], ['photo.required_without' => 'Choose a photo first.']);

        $this->inBag('staffPhoto', fn () => $photos->staff($user, $request->file('photo'), $request->boolean('remove_photo')));
        audit('user.photo_updated', $user, 'Changed own staff photo');

        return back()->with('success', $request->hasFile('photo') ? 'Your staff photo is saved.' : 'Your staff photo is removed.');
    }

    /** The photo and headline anyone can see on the public feed. */
    public function publicProfile(Request $request, ProfilePhotos $photos): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validateWithBag('publicProfile', [
            'headline' => ['nullable', 'string', 'max:120'],
            'public_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'remove_public_photo' => ['nullable', 'boolean'],
        ]);

        // The photo first: if it can't be read, nothing is half-saved.
        $this->inBag('publicProfile', fn () => $photos->public($user, $request->file('public_photo'), $request->boolean('remove_public_photo')), 'public_photo');
        $user->forceFill(['public_headline' => trim((string) ($data['headline'] ?? '')) ?: null])->save();
        audit('user.public_profile_updated', $user, 'Changed own public profile');

        return back()->with('success', 'Your public profile is saved.');
    }

    /** Shows a photo error beside the form it belongs to. */
    protected function inBag(string $bag, \Closure $save, string $field = 'photo'): void
    {
        try {
            $save();
        } catch (ValidationException $e) {
            throw ValidationException::withMessages([$field => $e->validator->errors()->first()])->errorBag($bag);
        }
    }

    public function password(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::defaults()],
        ]);

        $user->forceFill([
            'password' => $request->input('password'),
            'must_change_password' => false,
        ])->save();

        // Sign out every other session that used the old password.
        Auth::logoutOtherDevices($request->input('password'));
        $request->session()->regenerate();

        audit('user.password_changed', $user, 'Changed own password');

        return redirect()->to($user->homeUrl())->with('success', 'Password updated. Other sessions have been signed out.');
    }
}
