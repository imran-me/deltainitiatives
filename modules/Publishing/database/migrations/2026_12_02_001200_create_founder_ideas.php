<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Publishing\Models\FounderIdea;

/**
 * Owner, 1 Dec 2026: EON and Bhaba Jay are the founder's own ideas; show them on the Ideas page.
 * The owner gave the registration dates (January and October 2026). The SHA-256 fingerprints are made
 * when this runs, and the page shows that day, so they never look older than they are.
 * They did not come through the idea form, so they have no receipt, score or stage, and they
 * stay apart from public_ideas. Public facts only. Bangla waits for the owner: the section shows on
 * /bn/ideas once its wording (Admin > Settings) and an idea's Bangla text (Admin > Founder ideas) are filled in.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('founder_ideas')) {
            Schema::create('founder_ideas', function (Blueprint $table) {
                $table->id();
                $table->string('slug')->unique();
                foreach (['name', 'tagline', 'credit', 'registered', 'status', 'link_label'] as $column) {
                    $table->string($column)->nullable();
                    $table->string($column.'_bn')->nullable();
                }
                foreach (['problem', 'solution'] as $column) {
                    $table->text($column)->nullable();
                    $table->text($column.'_bn')->nullable();
                }
                $table->char('fingerprint', 64)->nullable();
                $table->timestamp('fingerprinted_at')->nullable();
                $table->string('link_url')->nullable();
                $table->string('logo_path')->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_published')->default(false)->index();
                $table->timestamps();
            });
        }

        $ideas = [
            [
                'slug' => 'eon',
                'name' => 'EON',
                'tagline' => 'An offline AI business assistant.',
                'credit' => 'Md Imran Hossain',
                'registered' => 'January 2026',
                'status' => 'Team EON: Top 20 finalist, Bangladesh AI Business Summit 2026',
                'problem' => 'The ERP holds the answer, but only after someone builds the report.',
                'solution' => 'Its own reasoning layer makes no outbound API calls. It speaks Bangla, English and Banglish, and is being validated with real businesses.',
                'link_url' => '/impact/eon',
                'link_label' => 'See how EON works',
                'logo_path' => null,
            ],
            [
                'slug' => 'bhaba-jay',
                'name' => 'Bhaba Jay',
                'tagline' => 'A Bangla knowledge brand for curious people.',
                'credit' => 'Md Imran Hossain',
                'registered' => 'October 2026',
                'status' => null,
                'problem' => null,
                'solution' => 'Posts, stories and videos about science, history, nature, psychology and more, for teens to adults.',
                'link_url' => 'https://www.facebook.com/bhabajay',
                'link_label' => 'Visit Bhaba Jay on Facebook',
                'logo_path' => 'images/ideas/bhaba-jay-reverse.svg',
            ],
        ];

        foreach ($ideas as $order => $idea) {
            if (! DB::table('founder_ideas')->where('slug', $idea['slug'])->exists()) {
                // Through the model, so the fingerprint is made from exactly this text.
                FounderIdea::query()->create($idea + ['sort_order' => $order, 'is_published' => true]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('founder_ideas');
    }
};
