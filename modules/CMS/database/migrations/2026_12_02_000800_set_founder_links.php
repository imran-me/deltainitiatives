<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Owner, 30 Nov 2026: the founder's own LinkedIn, Facebook and GitHub links. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('team_members')->where('name', 'Md Imran Hossain')->update([
            'linkedin_url' => 'https://www.linkedin.com/in/imranactually/',
            'facebook_url' => 'https://www.facebook.com/imranactually',
            'github_url' => 'https://github.com/imran-me/',
        ]);
    }

    public function down(): void {}
};
