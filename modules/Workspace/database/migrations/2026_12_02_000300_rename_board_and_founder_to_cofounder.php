<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Owner, 30 Nov 2026: no "Director" or "Founder", everyone is a co-founder.
 * Stored wording only. The role key board_director and the channel slug stay, so access is unchanged.
 * Each value changes only if it is still the old default, so admin edits are kept.
 */
return new class extends Migration
{
    private const SWAPS = [
        ['team_members', 'name', 'Md Imran Hossain', 'role', 'Founder', 'Co-founder'],
        ['team_members', 'name', 'Md Imran Hossain', 'role_bn', 'প্রতিষ্ঠাতা', 'সহ-প্রতিষ্ঠাতা'],
        ['people', 'slug', 'md-imran-hossain', 'role', 'Founder', 'Co-founder'],
        ['channels', 'slug', 'board', 'name', 'Board', 'Co-founders'],
        ['channels', 'slug', 'board', 'description', 'Private channel for the Board of Directors.', 'Private channel for the co-founders.'],
    ];

    public function up(): void
    {
        $this->swap(4, 5, 'Founder of Delta Initiatives.', 'Co-founder of Delta Initiatives.');
    }

    public function down(): void
    {
        $this->swap(5, 4, 'Co-founder of Delta Initiatives.', 'Founder of Delta Initiatives.');
    }

    private function swap(int $from, int $to, string $bioFrom, string $bioTo): void
    {
        foreach (self::SWAPS as $s) {
            if (Schema::hasTable($s[0]) && Schema::hasColumns($s[0], [$s[1], $s[3]])) {
                DB::table($s[0])->where($s[1], $s[2])->where($s[3], $s[$from])->update([$s[3] => $s[$to]]);
            }
        }

        foreach (['team_members' => ['name', 'Md Imran Hossain'], 'people' => ['slug', 'md-imran-hossain']] as $table => [$column, $value]) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'bio')) {
                continue;
            }
            foreach (DB::table($table)->where($column, $value)->get(['id', 'bio']) as $row) {
                if (str_starts_with((string) $row->bio, $bioFrom)) {
                    DB::table($table)->where('id', $row->id)->update(['bio' => $bioTo.substr($row->bio, strlen($bioFrom))]);
                }
            }
        }
    }
};
