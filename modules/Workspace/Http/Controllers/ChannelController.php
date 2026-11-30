<?php

namespace Modules\Workspace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Users\Models\User;
use Modules\Workspace\Models\Channel;
use Modules\Workspace\Services\Messenger;

/** Group settings: rename, delete (soft), remove / leave, and "pin this chat" for yourself. */
class ChannelController extends Controller
{
    public function update(Request $request, Channel $channel): RedirectResponse
    {
        Gate::authorize('manage', $channel);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:200'],
        ]);

        DB::transaction(function () use ($channel, $data) {
            // A space and its chat share one name.
            $channel->space?->update(['name' => $data['name'], 'description' => $data['description'] ?? null]);
            $channel->update(['name' => $data['name'], 'description' => $data['description'] ?? null]);
        });
        audit('channel.updated', $channel, "Renamed group to {$channel->name}");

        return back()->with('success', 'Group updated.');
    }

    /** Soft delete: the group disappears for everyone, the messages stay in the database. */
    public function destroy(Request $request, Channel $channel): RedirectResponse
    {
        Gate::authorize('delete', $channel);
        audit('channel.deleted', $channel, "Deleted group {$channel->name}");
        $channel->delete();

        return redirect()->route('admin.messages.index')->with('success', "The group {$channel->name} was deleted.");
    }

    /** Remove someone, or leave the group yourself. */
    public function removeMember(Request $request, Channel $channel, User $user): RedirectResponse
    {
        Gate::authorize('view', $channel);
        $leaving = $user->is($request->user());
        $leaving ? Gate::authorize('leave', $channel) : Gate::authorize('manage', $channel);

        $ids = $channel->members()->pluck('users.id')->all();
        abort_unless(in_array($user->id, $ids, true), 404);
        if (count($ids) <= 1) {
            return back()->with('error', 'A group needs at least one member. Delete the group instead.');
        }

        // A space's chat, board and members always change together.
        $channel->space
            ? $channel->space->syncMembers(array_diff($channel->space->members()->pluck('users.id')->all(), [$user->id]))
            : $channel->members()->detach($user->id);
        audit('channel.member_removed', $channel, $leaving ? "Left {$channel->name}" : "Removed {$user->name} from {$channel->name}");

        return $leaving
            ? redirect()->route('admin.messages.index')->with('success', "You left {$channel->name}.")
            : back()->with('success', "{$user->name} was removed from {$channel->name}.");
    }

    /** Pin / unpin this chat at the top of your own list. */
    public function pin(Request $request, Channel $channel): RedirectResponse
    {
        Gate::authorize('view', $channel);
        Messenger::markRead($channel, $request->user()); // makes sure the row exists
        $row = DB::table('channel_members')->where('channel_id', $channel->id)->where('user_id', $request->user()->id);
        $pinned = (bool) $row->value('pinned_at');
        $row->update(['pinned_at' => $pinned ? null : now()]);

        return back()->with('success', $pinned ? 'Chat unpinned.' : 'Chat pinned to the top of your list.');
    }
}
