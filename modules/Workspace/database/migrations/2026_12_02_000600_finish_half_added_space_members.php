<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adding someone who had already opened a space's chat failed halfway: they joined the space but not its chat
 * or board. Finishes only those additions (space member whose chat row is still is_member = false).
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['spaces', 'space_members', 'channel_members', 'board_members'] as $table) {
            if (! Schema::hasTable($table)) {
                return;
            }
        }

        $rows = DB::table('space_members')
            ->join('spaces', 'spaces.id', '=', 'space_members.space_id')
            ->join('channel_members', function ($join) {
                $join->on('channel_members.channel_id', '=', 'spaces.channel_id')
                    ->on('channel_members.user_id', '=', 'space_members.user_id');
            })
            ->where('channel_members.is_member', false)
            ->get(['channel_members.id as row_id', 'spaces.board_id', 'space_members.user_id']);

        foreach ($rows as $row) {
            DB::table('channel_members')->where('id', $row->row_id)->update(['is_member' => true, 'updated_at' => now()]);
            if ($row->board_id) {
                DB::table('board_members')->insertOrIgnore([
                    'board_id' => $row->board_id, 'user_id' => $row->user_id, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void {}
};
