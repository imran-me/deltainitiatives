<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * WP5 Talent module: verified talent profiles, engagements (admin only v1),
 * and relaxing member-only columns so type=talent join applications fit.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Safe to re-run: a failed MySQL run (Nov 29) left talents/engagements and a
        // half-made engagement_talent behind.
        if (! Schema::hasTable('talents')) {
        Schema::create('talents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('slug', 140)->unique();
            $table->string('name_en', 120);
            $table->string('name_bn', 120)->nullable();
            $table->string('discipline', 120)->nullable()->index();
            $table->string('university', 160)->nullable();
            $table->text('bio_en')->nullable();
            $table->text('bio_bn')->nullable();
            $table->json('skills')->nullable();
            $table->json('portfolio')->nullable();                   // [{title, url}]
            $table->string('availability', 20)->default('project'); // project | monthly | busy
            $table->timestamp('verified_at')->nullable();
            $table->string('photo')->nullable();
            $table->timestamp('photo_consent_at')->nullable();
            $table->string('rate_band', 60)->nullable();             // private, never rendered publicly
            $table->boolean('is_public')->default(true)->index();
            $table->string('email')->nullable();                     // private, admin only
            $table->unsignedBigInteger('join_application_id')->nullable()->index();
            $table->timestamps();
        });
        }

        if (! Schema::hasTable('engagements')) {
        Schema::create('engagements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('service_request_id')->nullable()->index();
            $table->string('title', 160);
            $table->string('status', 20)->default('active')->index(); // proposed | active | delivered | cancelled
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->timestamps();
        });
        }

        Schema::dropIfExists('engagement_talent');
        Schema::create('engagement_talent', function (Blueprint $table) {
            $table->id();
            $table->foreignId('engagement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('talent_id')->constrained('talents')->cascadeOnDelete();
            $table->string('role', 80)->nullable();
            $table->unique(['engagement_id', 'talent_id']);
        });

        // Talent applications do not collect these member-only fields.
        Schema::table('join_applications', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->change();
            $table->string('city', 80)->nullable()->change();
            $table->string('study_level', 30)->nullable()->change();
            $table->text('motivation')->nullable()->change();
            $table->string('availability', 10)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engagement_talent');
        Schema::dropIfExists('engagements');
        Schema::dropIfExists('talents');
    }
};
