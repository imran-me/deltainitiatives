<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * WP2 data layer (Programmes): a Programme can be a hackathon challenge, and
 * registrations can carry a team name. Additive only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('programmes', function (Blueprint $table) {
            $table->string('type', 20)->default('programme')->index(); // programme | hackathon
            $table->text('problem_en')->nullable();
            $table->text('problem_bn')->nullable();
            $table->unsignedBigInteger('problem_owner_partner_id')->nullable()->index(); // shown only if partner is signed
            $table->text('outcome_en')->nullable();
            $table->text('outcome_bn')->nullable();
            $table->string('status', 20)->default('draft')->index(); // draft | announced | open | judging | closed
            $table->json('scoring')->nullable();
        });

        Schema::table('event_registrations', function (Blueprint $table) {
            $table->string('team_name', 120)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('event_registrations', function (Blueprint $table) {
            $table->dropColumn('team_name');
        });

        Schema::table('programmes', function (Blueprint $table) {
            $table->dropIndex(['type']);
            $table->dropIndex(['problem_owner_partner_id']);
            $table->dropIndex(['status']);
            $table->dropColumn(['type', 'problem_en', 'problem_bn', 'problem_owner_partner_id', 'outcome_en', 'outcome_bn', 'status', 'scoring']);
        });
    }
};
