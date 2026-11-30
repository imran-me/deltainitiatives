<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Owner, 1 Dec 2026: keep the board with the task "Bismillah", remove the other one.
 * The empty board is the one the space "Co-founders Den" uses, so the space moves to the kept board first.
 * The empty board is archived (it can be restored), and the kept board gets the space's member list.
 * Does nothing unless the space and both boards are exactly the ones expected and the old board is empty.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('spaces') || ! Schema::hasTable('tasks')) {
            return;
        }

        $spaces = DB::table('spaces')->where('name', 'Co-founders Den')->whereNull('archived_at')->get();
        $keep = DB::table('boards')->where('name', 'Co-founders Den: Task')->whereNull('archived_at')
            ->whereIn('id', DB::table('tasks')->whereRaw('lower(trim(title)) = ?', ['bismillah'])->select('board_id'))->get();

        if ($spaces->count() !== 1 || $keep->count() !== 1) {
            return;
        }

        $space = $spaces->first();
        $keepId = $keep->first()->id;
        $old = DB::table('boards')->where('id', $space->board_id)->where('name', 'Co-founders Den')->whereNull('archived_at')->first();

        if (! $old || $old->id === $keepId
            || DB::table('tasks')->where('board_id', $old->id)->exists()
            || DB::table('spaces')->where('board_id', $keepId)->exists()) {
            return;
        }

        DB::transaction(function () use ($space, $keepId, $old) {
            $now = now();
            DB::table('spaces')->where('id', $space->id)->update(['board_id' => $keepId, 'updated_at' => $now]);
            DB::table('boards')->where('id', $old->id)->update(['archived_at' => $now, 'updated_at' => $now]);

            $members = DB::table('space_members')->where('space_id', $space->id)->pluck('user_id');
            if ($members->isNotEmpty()) {
                foreach ($members as $userId) {
                    DB::table('board_members')->insertOrIgnore(['board_id' => $keepId, 'user_id' => $userId, 'created_at' => $now, 'updated_at' => $now]);
                }
                DB::table('board_members')->where('board_id', $keepId)->whereNotIn('user_id', $members)->delete();
            }
        });
    }

    public function down(): void {}
};
