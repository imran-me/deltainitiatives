<?php

namespace Modules\Users\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\Users\Models\User;
use Modules\Users\Notifications\AccessRequestMail;

/** Approve / decline self-registered accounts. Protected roles (Super Admin, Admin, Board) need a Super Admin. */
class AccessRequestController extends Controller
{
    public function index(Request $request): View
    {
        $me = $request->user();

        return view('users::admin.requests', [
            'pending' => User::query()->where('approval_status', 'pending')->latest()->get(),
            'recent' => User::query()->whereIn('approval_status', ['approved', 'rejected'])->whereNotNull('reviewed_at')
                ->with('reviewer')->latest('reviewed_at')->limit(20)->get(),
            'roles' => collect(config('users.roles'))->filter(fn ($r, $key) => User::canAssign($me, $key))->map(fn ($r) => $r['label'])->all(),
        ]);
    }

    public function approve(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isPending(), 404);
        $data = $request->validate(['role' => ['required', Rule::in(array_keys(config('users.roles')))]]);
        abort_unless(User::canAssign($request->user(), $data['role']), 403, 'Only a Super Admin can approve Board of Directors, Admin or Super Admin accounts.');

        $user->forceFill([
            'role' => $data['role'], 'is_active' => true, 'approval_status' => 'approved',
            'reviewed_by' => $request->user()->id, 'reviewed_at' => now(), 'review_note' => null,
        ])->save();
        audit('user.access_approved', $user, "Approved {$user->email} as {$user->roleLabel()}", ['role' => $user->role]);

        $this->mail($user, 'approved');

        return back()->with('success', "{$user->name} is approved as {$user->roleLabel()}. They can sign in now with their own password.");
    }

    public function reject(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isPending(), 404);
        abort_unless(User::canAssign($request->user(), (string) $user->requested_role), 403, 'Only a Super Admin can decline this request.');
        $data = $request->validate(['review_note' => ['nullable', 'string', 'max:500']]);

        $user->forceFill([
            'is_active' => false, 'approval_status' => 'rejected',
            'reviewed_by' => $request->user()->id, 'reviewed_at' => now(), 'review_note' => $data['review_note'] ?? null,
        ])->save();
        audit('user.access_rejected', $user, "Declined access for {$user->email}");

        $this->mail($user, 'rejected', $data['review_note'] ?? null);

        return back()->with('success', "The request from {$user->name} was declined.");
    }

    protected function mail(User $user, string $kind, ?string $note = null): void
    {
        try {
            $user->notify(new AccessRequestMail($kind, $user, $note));
        } catch (\Throwable $e) {
            Log::warning("Access {$kind} e-mail failed: ".$e->getMessage());
        }
    }
}
