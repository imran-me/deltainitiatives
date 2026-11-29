<?php

namespace Modules\Publishing\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds the EON case study (real, already-public facts). Idempotent: an existing
 * row is never overwritten, so admin edits survive. No other case studies are seeded.
 */
class CaseStudySeeder extends Seeder
{
    public function run(): void
    {
        self::seedEon();
    }

    public static function seedEon(): void
    {
        if (DB::table('case_studies')->where('slug', 'eon')->exists()) {
            return;
        }

        DB::table('case_studies')->insert([
            'slug' => 'eon',
            'title_en' => 'EON: an offline AI business assistant',
            'title_bn' => 'ইওন: অফলাইন এআই বিজনেস সহকারী',
            'stage' => 'pitched',
            'summary_en' => "Delta Initiatives' first project: an offline, AI-powered business intelligence assistant with its own independent reasoning layer (no outbound API calls), speaking Bangla, English and Banglish.",
            'summary_bn' => 'ডেল্টা ইনিশিয়েটিভসের প্রথম প্রকল্প: একটি অফলাইন, এআই-চালিত বিজনেস ইন্টেলিজেন্স সহকারী, যার নিজস্ব স্বাধীন যুক্তি-স্তর আছে (বাইরের কোনো API কল নেই), আর কথা বলে বাংলা, ইংরেজি ও বাংলিশে।',
            'outcome_en' => 'Top 20 finalist, Bangladesh AI Business Summit 2026.',
            'outcome_bn' => 'বাংলাদেশ এআই বিজনেস সামিট ২০২৬-এর সেরা ২০ ফাইনালিস্ট।',
            'evidence' => json_encode([['label' => 'Summit booth photo', 'url' => '/images/eon/eon-summit-booth.webp']]),
            'cover_path' => 'images/eon/eon-summit-booth.webp',
            'sort_order' => 0,
            'is_published' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
