<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * WP2 data layer (Applications): type=talent applications for /talent/join,
 * converted by an admin into a Talent profile. Additive only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('join_applications', function (Blueprint $table) {
            $table->string('type', 20)->default('member')->index(); // member | talent
            $table->string('discipline', 120)->nullable();
            $table->json('portfolio')->nullable();                  // [{title, url}]
            $table->unsignedBigInteger('talent_id')->nullable()->index(); // set when converted
            $table->timestamp('converted_at')->nullable();
        });

        // Talent applications have no member role.
        Schema::table('join_applications', function (Blueprint $table) {
            $table->string('role', 20)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('join_applications', function (Blueprint $table) {
            $table->dropIndex(['type']);
            $table->dropIndex(['talent_id']);
            $table->dropColumn(['type', 'discipline', 'portfolio', 'talent_id', 'converted_at']);
        });
    }
};
