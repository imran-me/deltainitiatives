<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Owner, 1 Dec 2026: a new co-founder (skipped if already in the team).
 * No private contact details here: the repository is public. Bangla name and role wait for the owner.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('team_members')->whereRaw('lower(name) = ?', ['md rasel mia'])->exists()) {
            return;
        }

        DB::table('team_members')->insert([
            'name' => 'Md Rasel Mia',
            'role' => 'Co-founder (Finance & Legal)',
            'group' => 'team',
            'photo_path' => 'images/people/md-rasel-mia.webp',
            'linkedin_url' => 'https://www.linkedin.com/in/md-rasel-mia-3a5a122b6/',
            'facebook_url' => 'https://www.facebook.com/rassell.ahmmed',
            'sort_order' => 4,
            'is_published' => true,
            'is_demo' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('team_members')->where('name', 'Md Rasel Mia')
            ->where('photo_path', 'images/people/md-rasel-mia.webp')->delete();
    }
};
