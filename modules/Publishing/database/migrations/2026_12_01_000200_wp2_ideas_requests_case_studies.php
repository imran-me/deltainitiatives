<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * WP2 data layer (Publishing): PublicIdea link to its submission, ServiceRequest
 * hire fields, and the new case_studies table seeded with EON. Additive only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('public_ideas', function (Blueprint $table) {
            $table->unsignedBigInteger('idea_submission_id')->nullable()->index();
            $table->timestamp('published_at')->nullable()->index();
        });
        DB::table('public_ideas')->where('is_published', true)->whereNull('published_at')->update(['published_at' => DB::raw('created_at')]);

        Schema::table('service_requests', function (Blueprint $table) {
            $table->unsignedBigInteger('service_id')->nullable()->index();
            $table->string('engagement_type', 20)->nullable();      // project | monthly | long_term
            $table->string('budget_band', 20)->nullable();          // on_request | under_1l | 1l_5l | over_5l
            $table->string('timeline', 120)->nullable();
            $table->unsignedBigInteger('talent_id')->nullable()->index();
            $table->string('source', 20)->default('site')->index(); // site | fiverr | upwork
        });
        Schema::table('service_requests', function (Blueprint $table) {
            $table->string('organization', 160)->nullable()->change();
        });

        Schema::create('case_studies', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title_en');
            $table->string('title_bn')->nullable();
            $table->unsignedBigInteger('idea_submission_id')->nullable()->index();
            $table->unsignedBigInteger('partner_id')->nullable()->index();
            $table->string('stage', 20)->nullable();
            $table->text('summary_en')->nullable();
            $table->text('summary_bn')->nullable();
            $table->text('outcome_en')->nullable();
            $table->text('outcome_bn')->nullable();
            $table->json('evidence')->nullable(); // [{label, url}]
            $table->string('cover_path')->nullable();
            $table->date('started_on')->nullable();
            $table->date('outcome_on')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        // The one real case study: EON (facts already published on the site).
        \Modules\Publishing\Seeders\CaseStudySeeder::seedEon();
    }

    public function down(): void
    {
        Schema::dropIfExists('case_studies');

        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropIndex(['service_id']);
            $table->dropIndex(['talent_id']);
            $table->dropIndex(['source']);
            $table->dropColumn(['service_id', 'engagement_type', 'budget_band', 'timeline', 'talent_id', 'source']);
        });

        Schema::table('public_ideas', function (Blueprint $table) {
            $table->dropIndex(['idea_submission_id']);
            $table->dropIndex(['published_at']);
            $table->dropColumn(['idea_submission_id', 'published_at']);
        });
    }
};
