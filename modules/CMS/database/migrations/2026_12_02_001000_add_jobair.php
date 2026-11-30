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
        if (DB::table('team_members')->where('name', 'Md Jobair Hassan')->exists()) {
            return;
        }

        DB::table('team_members')->insert([
            'name' => 'Md Jobair Hassan',
            'role' => 'Co-founder (Administration)',
            'group' => 'team',
            'photo_path' => 'images/people/md-jobair-hassan.webp',
            'linkedin_url' => 'https://www.linkedin.com/in/md-jobair-14819529a/',
            'github_url' => 'https://github.com/BenMuhammadJobair',
            'facebook_url' => 'https://www.facebook.com/md.jobair.741513',
            'sort_order' => 3,
            'is_published' => true,
            'is_demo' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('team_members')->where('name', 'Md Jobair Hassan')
            ->where('photo_path', 'images/people/md-jobair-hassan.webp')->delete();
    }
};
