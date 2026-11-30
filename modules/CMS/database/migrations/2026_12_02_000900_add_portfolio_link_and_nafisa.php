<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Owner, 30 Nov 2026: portfolio link on team cards, and a new co-founder (skipped if already in the team).
 * No private contact details here: the repository is public. Bangla name and role wait for the owner.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('team_members', 'portfolio_url')) {
            Schema::table('team_members', fn (Blueprint $t) => $t->string('portfolio_url')->nullable()->after('facebook_url'));
        }

        if (DB::table('team_members')->where('name', 'Nafisa Tabassum Nusrat')->exists()) {
            return;
        }

        DB::table('team_members')->insert([
            'name' => 'Nafisa Tabassum Nusrat',
            'role' => 'Co-founder (Events & Coordination)',
            'group' => 'team',
            'photo_path' => 'images/people/nafisa-tabassum-nusrat.webp',
            'linkedin_url' => 'https://www.linkedin.com/in/nafisa-tabassum-nusrat-957a85452',
            'github_url' => 'https://github.com/nafisatabassumnusrat',
            'facebook_url' => 'https://www.facebook.com/nafisa.tabassum.nusrat.2024/',
            'portfolio_url' => 'https://nafisa-tabassum-nusrat-upadeted-por.vercel.app/',
            'sort_order' => 2,
            'is_published' => true,
            'is_demo' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('team_members')->where('name', 'Nafisa Tabassum Nusrat')
            ->where('photo_path', 'images/people/nafisa-tabassum-nusrat.webp')->delete();

        if (Schema::hasColumn('team_members', 'portfolio_url')) {
            Schema::table('team_members', fn (Blueprint $t) => $t->dropColumn('portfolio_url'));
        }
    }
};
