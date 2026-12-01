<?php

namespace Modules\Workspace\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Modules\Workspace\Models\PushSubscription;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('workspace::notifications.index', [
            'notifications' => $user->notifications()->latest()->limit(50)->get(),
            'vapidPublic' => config('workspace.vapid.public'),
            'devices' => PushSubscription::query()->where('user_id', $user->id)->count(),
        ]);
    }

    public function open(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        $url = (string) ($notification->data['url'] ?? route('admin.dashboard'));

        // Only ever send people to pages on this site.
        return redirect()->to(str_starts_with($url, url('/')) || str_starts_with($url, '/') ? $url : route('admin.dashboard'));
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back();
    }

    public function preferences(Request $request): RedirectResponse
    {
        $request->user()->forceFill([
            'push_dms' => $request->boolean('push_dms'),
            'push_mentions' => $request->boolean('push_mentions'),
            'push_tasks' => $request->boolean('push_tasks'),
            'digest_email' => $request->boolean('digest_email'),
        ])->save();

        return back()->with('success', 'Notification settings saved.');
    }

    public function subscribe(Request $request): JsonResponse
    {
        $data = $request->validate([
            'endpoint' => ['required', 'url:https', 'max:2000', fn (string $attribute, mixed $value, \Closure $fail) => PushSubscription::isAlertService((string) $value)
                ? null : $fail('Alerts are not supported in this browser.')],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'contentEncoding' => ['nullable', 'in:aesgcm,aes128gcm'],
        ]);

        PushSubscription::query()->updateOrCreate(
            ['endpoint_hash' => hash('sha256', $data['endpoint'])],
            [
                'user_id' => $request->user()->id, 'endpoint' => $data['endpoint'],
                'public_key' => $data['keys']['p256dh'], 'auth_token' => $data['keys']['auth'],
                'content_encoding' => $data['contentEncoding'] ?? 'aesgcm',
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            ],
        );

        return response()->json(['ok' => true], 201);
    }

    public function unsubscribe(Request $request): JsonResponse
    {
        $data = $request->validate(['endpoint' => ['required', 'url', 'max:2000']]);

        PushSubscription::query()->where('user_id', $request->user()->id)
            ->where('endpoint_hash', hash('sha256', $data['endpoint']))->delete();

        return response()->json(['ok' => true]);
    }
}
