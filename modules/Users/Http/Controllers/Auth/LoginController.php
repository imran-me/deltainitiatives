<?php

namespace Modules\Users\Http\Controllers\Auth;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Modules\Core\Rules\Turnstile;

class LoginController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('admin.dashboard');
        }

        return view('users::auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'cf-turnstile-response' => [new Turnstile],
        ]);

        $attempt = [
            'email' => mb_strtolower(trim($credentials['email'])),
            'password' => $credentials['password'],
            'is_active' => true,
        ];

        // Right password on a self-registered account that is not approved yet: say so plainly.
        $waiting = \Modules\Users\Models\User::query()->where('email', $attempt['email'])->whereIn('approval_status', ['pending', 'rejected'])->first();
        if ($waiting && \Illuminate\Support\Facades\Hash::check($attempt['password'], $waiting->password)) {
            throw ValidationException::withMessages([
                'email' => $waiting->isPending()
                    ? 'Your account is waiting for approval. You will get an e-mail as soon as an admin approves it.'
                    : 'Your access request was not approved. Please contact the Delta Initiatives team.',
            ]);
        }

        if (! Auth::attempt($attempt, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Those details do not match an active account.',
            ]);
        }

        $request->session()->regenerate();

        // People without a dashboard (Feed Members) always go to the feed, even if an admin page was saved.
        if (! $request->user()->hasPermission('dashboard.view')) {
            $next = (string) $request->session()->pull('url.intended');

            return redirect()->to($next === route('bn.feed.index') && ! $request->user()->must_change_password ? $next : $request->user()->homeUrl());
        }

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('status', 'You have been signed out.');
    }
}
