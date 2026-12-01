<?php

namespace Modules\Users\Http\Controllers\Auth;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Modules\Core\Rules\Turnstile;
use Modules\Users\Models\User;
use Modules\Users\Notifications\AccessRequestMail;

/**
 * Public "Request access": the person chooses their own password, the account is created
 * INACTIVE and pending; it only works after an Admin / Super Admin approves it.
 */
class RegisterController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->to(Auth::user()->homeUrl());
        }

        // The feed's "Register" link suggests Feed Member; whoever approves the request still decides the role.
        return view('users::auth.register', [
            'roles' => $this->roleOptions(),
            'suggested' => request()->query('join') === 'feed' ? 'feed_member' : 'member',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Honeypot: real people never fill the hidden "website" field.
        if (filled($request->input('website'))) {
            return redirect()->route('admin.register.done');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'title' => ['nullable', 'string', 'max:120'],
            'requested_role' => ['required', Rule::in(User::REQUESTABLE_ROLES)],
            'request_note' => ['nullable', 'string', 'max:500'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'cf-turnstile-response' => [new Turnstile],
        ]);
        $email = mb_strtolower(trim($data['email']));

        // Same answer whether or not the address already has an account (no account fishing).
        if (User::query()->where('email', $email)->exists()) {
            return redirect()->route('admin.register.done');
        }

        $user = User::query()->create([
            'name' => $data['name'], 'email' => $email, 'phone' => $data['phone'] ?? null, 'title' => $data['title'] ?? null,
            'password' => $data['password'],
            'role' => 'member', // placeholder until approved; the account cannot sign in anyway
            'requested_role' => $data['requested_role'],
            'request_note' => $data['request_note'] ?? null,
            'is_active' => false,
            'approval_status' => 'pending',
            'must_change_password' => false,
        ]);
        app(\Modules\Core\Services\AuditLogger::class)->log('user.access_requested', $user,
            "{$user->email} asked for access as ".(config("users.roles.{$user->requested_role}.label") ?? $user->requested_role), [], $user->id);

        $this->notifyApprovers($user);

        return redirect()->route('admin.register.done');
    }

    public function done(): View
    {
        return view('users::auth.register-done');
    }

    /** Super Admins always; Admins too when the requested role is not protected. Bell + push + e-mail. */
    protected function notifyApprovers(User $applicant): void
    {
        $approvers = User::query()->active()->get()
            ->filter(fn (User $u) => User::canAssign($u, $applicant->requested_role));

        foreach ($approvers as $approver) {
            if (class_exists(\Modules\Workspace\Services\Notifier::class)) {
                try {
                    app(\Modules\Workspace\Services\Notifier::class)->send($approver, 'task', 'New access request',
                        "{$applicant->name} wants to join as ".(config("users.roles.{$applicant->requested_role}.label") ?? 'member'), route('admin.users.requests'));
                } catch (\Throwable $e) {
                    Log::warning('Access request bell/push failed: '.$e->getMessage());
                }
            }
            try {
                $approver->notify(new AccessRequestMail('requested', $applicant));
            } catch (\Throwable $e) {
                Log::warning('Access request e-mail failed: '.$e->getMessage());
            }
        }
    }

    /** @return array<string, string> */
    protected function roleOptions(): array
    {
        return collect(User::REQUESTABLE_ROLES)->mapWithKeys(fn ($r) => [$r => config("users.roles.{$r}.label") ?? $r])->all();
    }
}
