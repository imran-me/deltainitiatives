<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Round 23: /bn/about printed the founder's name and role in English. Deploys only migrate (never seed),
 * so the Bangla name/role go in here. Touches only the founder row; no-op when the row or columns are absent,
 * and never overwrites a Bangla value an admin has already set.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('team_members') || ! Schema::hasColumns('team_members', ['name_bn', 'role_bn'])) {
            return;
        }

        $row = fn () => DB::table('team_members')->where('name', 'Md Imran Hossain');

        $row()->where(fn ($q) => $q->whereNull('name_bn')->orWhere('name_bn', ''))->update(['name_bn' => 'মো. ইমরান হোসেন']);
        $row()->where(fn ($q) => $q->whereNull('role_bn')->orWhere('role_bn', ''))->update(['role_bn' => 'প্রতিষ্ঠাতা']);
    }

    public function down(): void
    {
        if (! Schema::hasTable('team_members') || ! Schema::hasColumns('team_members', ['name_bn', 'role_bn'])) {
            return;
        }

        DB::table('team_members')->where('name', 'Md Imran Hossain')->where('name_bn', 'মো. ইমরান হোসেন')->update(['name_bn' => null]);
        DB::table('team_members')->where('name', 'Md Imran Hossain')->where('role_bn', 'প্রতিষ্ঠাতা')->update(['role_bn' => null]);
    }
};
