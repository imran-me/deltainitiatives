<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * WP2 data layer: Real-Problem Test fields, public stage, permanent public_code,
 * co-authors, 0-20 score columns and outcomes. Additive only: no column is dropped.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('idea_submissions', function (Blueprint $table) {
            $table->string('public_code', 32)->nullable()->unique()->after('code');
            $table->string('stage', 20)->default('submitted')->index()->after('status');
            $table->text('problem_owner')->nullable();
            $table->text('evidence')->nullable();
            $table->text('who_pays')->nullable();
            $table->text('implementer')->nullable();
            $table->string('cost_to_try', 255)->nullable();
            $table->string('sector', 40)->nullable()->index();
            $table->json('sdg_tags')->nullable();
            $table->boolean('consent_to_publish')->default(false)->index();
        });

        // Contest fields leave the form; keep the columns, nullable.
        Schema::table('idea_submissions', function (Blueprint $table) {
            $table->unsignedTinyInteger('team_size')->nullable()->default(null)->change();
        });

        // Existing ideas keep their ID as the permanent public code.
        DB::table('idea_submissions')->whereNull('public_code')->update(['public_code' => DB::raw('code')]);

        Schema::create('idea_authors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('idea_submission_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('talent_id')->nullable()->index(); // Talent module (WP5); no FK so modules stay independent
            $table->string('name', 160);
            $table->string('email')->nullable();
            $table->string('role', 80)->nullable();
            $table->unsignedTinyInteger('share')->nullable(); // percent
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('idea_scores', function (Blueprint $table) {
            foreach (['real_problem', 'who_pays', 'buildable', 'implementer', 'change'] as $c) {
                $table->unsignedTinyInteger($c)->nullable(); // 0-20 each; deliberately no wow column
            }
            $table->unsignedTinyInteger('total')->nullable();
        });

        Schema::create('idea_outcomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('idea_submission_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20)->index(); // pitched_to | in_talks | pilot | implemented
            $table->string('counterparty', 200);
            $table->date('date')->nullable();
            $table->string('evidence_url', 500)->nullable();
            $table->boolean('is_public')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idea_outcomes');
        Schema::dropIfExists('idea_authors');

        Schema::table('idea_scores', function (Blueprint $table) {
            $table->dropColumn(['real_problem', 'who_pays', 'buildable', 'implementer', 'change', 'total']);
        });

        Schema::table('idea_submissions', function (Blueprint $table) {
            $table->dropUnique(['public_code']);
            $table->dropIndex(['stage']);
            $table->dropIndex(['sector']);
            $table->dropIndex(['consent_to_publish']);
            $table->dropColumn(['public_code', 'stage', 'problem_owner', 'evidence', 'who_pays', 'implementer',
                'cost_to_try', 'sector', 'sdg_tags', 'consent_to_publish']);
        });
    }
};
