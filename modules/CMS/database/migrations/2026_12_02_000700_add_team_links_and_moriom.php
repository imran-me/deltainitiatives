<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Owner, 30 Nov 2026: GitHub and Facebook links on team cards, and a new co-founder.
 * Skipped if that person is already in the team. No e-mail here: the repository is public.
 * Bangla name and role are left empty (the page falls back to English) until the owner gives them.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['github_url', 'facebook_url'] as $column) {
            if (! Schema::hasColumn('team_members', $column)) {
                Schema::table('team_members', fn (Blueprint $t) => $t->string($column)->nullable()->after('linkedin_url'));
            }
        }

        if (DB::table('team_members')->where('name', 'Moriom Binte Habib')->exists()) {
            return;
        }

        DB::table('team_members')->insert([
            'name' => 'Moriom Binte Habib',
            'role' => 'Co-founder (Media & Public Affairs)',
            'group' => 'team',
            'photo_path' => 'images/people/moriom-binte-habib.webp',
            'linkedin_url' => 'https://www.linkedin.com/in/moriom-binte-habib-265566452',
            'github_url' => 'https://github.com/moriombintehabib774',
            'facebook_url' => 'https://www.facebook.com/share/1BmZMEhMBw/',
            'sort_order' => 1,
            'is_published' => true,
            'is_demo' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('team_members')->where('name', 'Moriom Binte Habib')
            ->where('photo_path', 'images/people/moriom-binte-habib.webp')->delete();

        foreach (['github_url', 'facebook_url'] as $column) {
            if (Schema::hasColumn('team_members', $column)) {
                Schema::table('team_members', fn (Blueprint $t) => $t->dropColumn($column));
            }
        }
    }
};
