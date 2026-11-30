<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Owner, 30 Nov 2026: only Md Imran Hossain is Founder; everyone else is Co-founder.
 * Undoes the personal-title part of 2026_12_02_000300. Each value changes only if it is still what that
 * migration set, so admin edits are kept. down() does nothing: the owner wants this title.
 */
return new class extends Migration
{
    public function up(): void
    {
        $rows = [
            ['team_members', 'name', 'Md Imran Hossain', 'role', 'Co-founder', 'Founder'],
            ['team_members', 'name', 'Md Imran Hossain', 'role_bn', 'সহ-প্রতিষ্ঠাতা', 'প্রতিষ্ঠাতা'],
            ['people', 'slug', 'md-imran-hossain', 'role', 'Co-founder', 'Founder'],
        ];
        foreach ($rows as [$table, $key, $value, $column, $old, $new]) {
            if (Schema::hasTable($table) && Schema::hasColumns($table, [$key, $column])) {
                DB::table($table)->where($key, $value)->where($column, $old)->update([$column => $new]);
            }
        }

        $old = 'Co-founder of Delta Initiatives.';
        foreach (['team_members' => ['name', 'Md Imran Hossain'], 'people' => ['slug', 'md-imran-hossain']] as $table => [$key, $value]) {
            if (! Schema::hasTable($table) || ! Schema::hasColumns($table, [$key, 'bio'])) {
                continue;
            }
            foreach (DB::table($table)->where($key, $value)->get(['id', 'bio']) as $row) {
                if (str_starts_with((string) $row->bio, $old)) {
                    DB::table($table)->where('id', $row->id)
                        ->update(['bio' => 'Founder of Delta Initiatives.'.substr($row->bio, strlen($old))]);
                }
            }
        }
    }

    public function down(): void {}
};
