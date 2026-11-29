<?php

namespace Modules\CMS\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * The six Delta Build service lines (spec section 5 copy). Idempotent: existing
 * rows are left untouched so admin edits are never overwritten.
 */
class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        self::seedLines();
    }

    /** @return array<int, array<string, mixed>> */
    public static function lines(): array
    {
        return [
            ['slug' => 'software-development', 'icon' => 'code', 'title_en' => 'Software development',
                'outcome_en' => 'Apps and tools built around one real workflow.',
                'deliverables' => ['en' => ['Workflow map', 'Working app or tool', 'Source code and handover notes', 'Support after launch']],
                'engagement_types' => ['project', 'monthly']],
            ['slug' => 'custom-systems-erp', 'icon' => 'layers', 'title_en' => 'Custom systems & ERP',
                'outcome_en' => 'Inventory, HR, accounts: one system that fits how you work.',
                'deliverables' => ['en' => ['Process review', 'Configured system', 'Data migration', 'Staff training']],
                'engagement_types' => ['project', 'monthly']],
            ['slug' => 'brand-to-market', 'icon' => 'megaphone', 'title_en' => 'Brand to market',
                'outcome_en' => 'From name and logo to first sales.',
                'deliverables' => ['en' => ['Name and logo', 'Brand guide', 'Launch materials', 'First sales channel']],
                'engagement_types' => ['project', 'monthly']],
            ['slug' => 'idea-to-venture', 'icon' => 'rocket', 'title_en' => 'Idea to venture',
                'outcome_en' => 'Shape a raw idea into a tested plan, then a registered, running business.',
                'deliverables' => ['en' => ['Problem and buyer check', 'Tested plan', 'Prototype', 'Registration support']],
                'engagement_types' => ['project']],
            ['slug' => 'web-development', 'icon' => 'globe', 'title_en' => 'Web development',
                'outcome_en' => 'Fast, bilingual sites that load on a 3G phone.',
                'deliverables' => ['en' => ['Bilingual site', 'Content setup', 'Hosting and domain setup', 'Speed check on a 3G phone']],
                'engagement_types' => ['project', 'monthly']],
            ['slug' => 'research-assistance', 'icon' => 'search', 'title_en' => 'Research assistance',
                'outcome_en' => 'Paid student researchers for surveys, data and literature reviews.',
                'deliverables' => ['en' => ['Survey design and fieldwork', 'Data cleaning and analysis', 'Literature review', 'Short written report']],
                'engagement_types' => ['project', 'research']],
        ];
        // OWNER: Bangla titles/outcomes and deliverable lists to be confirmed by a native editor.
    }

    public static function seedLines(): void
    {
        foreach (self::lines() as $i => $line) {
            if (DB::table('services')->where('slug', $line['slug'])->exists()) {
                continue;
            }
            DB::table('services')->insert([
                'slug' => $line['slug'],
                'title_en' => $line['title_en'],
                'outcome_en' => $line['outcome_en'],
                'deliverables' => json_encode($line['deliverables'], JSON_UNESCAPED_UNICODE),
                'engagement_types' => json_encode($line['engagement_types']),
                'icon' => $line['icon'],
                'order' => $i + 1,
                'is_published' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
