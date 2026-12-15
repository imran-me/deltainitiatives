<?php

namespace Tests\Unit;

use Modules\Core\Support\FolderSketch;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class FolderSketchTest extends TestCase
{
    /** Every deliverable seeded by ServiceSeeder gets a drawing that matches it. */
    public static function seededDeliverables(): array
    {
        return [
            ['Workflow map', 'flow'],
            ['Working app or tool', 'app'],
            ['Source code and handover notes', 'code'],
            ['Support after launch', 'support'],
            ['Process review', 'review'],
            ['Configured system', 'settings'],
            ['Data migration', 'migration'],
            ['Staff training', 'training'],
            ['Name and logo', 'logo'],
            ['Brand guide', 'palette'],
            ['Launch materials', 'launch'],
            ['First sales channel', 'sales'],
            ['Problem and buyer check', 'persona'],
            ['Tested plan', 'plan'],
            ['Prototype', 'prototype'],
            ['Registration support', 'certificate'],
            ['Bilingual site', 'website'],
            ['Content setup', 'cms'],
            ['Hosting and domain setup', 'hosting'],
            ['Speed check on a 3G phone', 'speed'],
            ['Survey design and fieldwork', 'survey'],
            ['Data cleaning and analysis', 'chart'],
            ['Literature review', 'literature'],
            ['Short written report', 'report'],
        ];
    }

    #[DataProvider('seededDeliverables')]
    public function test_seeded_deliverables_get_a_matching_drawing(string $title, string $sketch): void
    {
        $this->assertSame($sketch, FolderSketch::for($title));
    }

    public function test_unmatched_titles_cycle_through_the_fallback_drawings(): void
    {
        $this->assertSame('report', FolderSketch::for('Something new', 1));
        $this->assertSame('chart', FolderSketch::for('Something new', 2));
        $this->assertSame('report', FolderSketch::for('Something new', 5));
    }

    public function test_every_name_has_a_drawing(): void
    {
        $view = file_get_contents(__DIR__.'/../../modules/Core/resources/views/components/ui/folder-sketch.blade.php');

        foreach (FolderSketch::names() as $name) {
            if ($name === 'report') {
                $this->assertStringContainsString('@default', $view);

                continue;
            }
            $this->assertStringContainsString("@case('{$name}')", $view, "No drawing for '{$name}'");
        }
    }

    /** Each drawing opens to three short, filled-in pages whose pictures are real drawings. */
    public function test_every_folder_opens_to_three_related_pages(): void
    {
        $names = FolderSketch::names();

        foreach ($names as $name) {
            $pages = FolderSketch::pages($name);
            $this->assertCount(3, $pages, $name);
            $this->assertCount(3, array_unique(array_column($pages, 'title')), $name.': page titles repeat');
            $this->assertContains($pages[0]['art'], $names, $name);

            foreach ($pages as $page) {
                $this->assertContains($page['art'], $names, $name.': '.$page['title']);
                foreach (['title', 'meta', 'tag'] as $field) {
                    $this->assertNotSame('', trim($page[$field]), $name.': empty '.$field);
                }
                // One line on the card; longer meta lines get cut with an ellipsis.
                $this->assertLessThanOrEqual(23, mb_strlen($page['meta']), $name.': '.$page['meta']);
                $this->assertLessThanOrEqual(20, mb_strlen($page['title']), $name.': '.$page['title']);
            }
        }
    }

    public function test_unknown_drawings_fall_back_to_the_report_pages(): void
    {
        $this->assertSame(FolderSketch::pages('report'), FolderSketch::pages('no-such-drawing'));
    }
}
