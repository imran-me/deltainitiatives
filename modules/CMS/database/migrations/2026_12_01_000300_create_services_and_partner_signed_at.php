<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * WP2 data layer (CMS): Delta Build service lines, and Partner.signed_at
 * (public scope = signed partners only). Additive only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title_en');
            $table->string('title_bn')->nullable();
            $table->string('outcome_en', 300);
            $table->string('outcome_bn', 300)->nullable();
            $table->json('deliverables')->nullable();      // {en: [...], bn: [...]}
            $table->json('engagement_types')->nullable();  // ['project','monthly','research']
            $table->string('icon', 60)->nullable();
            $table->unsignedInteger('order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::table('partners', function (Blueprint $table) {
            $table->timestamp('signed_at')->nullable()->index();
        });

        \Modules\CMS\Seeders\ServiceSeeder::seedLines();
    }

    public function down(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            $table->dropIndex(['signed_at']);
            $table->dropColumn('signed_at');
        });

        Schema::dropIfExists('services');
    }
};
