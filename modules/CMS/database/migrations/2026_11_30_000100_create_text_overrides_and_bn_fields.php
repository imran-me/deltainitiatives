<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Every piece of text / image / SEO tag the public pages print. The page keeps its
        // built-in wording as the default; a row with a replacement overrides it site-wide.
        Schema::create('text_overrides', function (Blueprint $table) {
            $table->id();
            $table->string('hash', 40)->unique();
            $table->string('kind', 20)->index(); // text | title | description | image | alt | placeholder
            $table->string('locale', 5)->default('en')->index();
            $table->text('original');
            $table->text('replacement')->nullable();
            $table->string('page', 190)->nullable()->index();
            $table->timestamps();
        });

        foreach (['team_members', 'people'] as $tableName) {
            if (Schema::hasTable($tableName)) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                    $table->string('name_bn')->nullable();
                    $table->string('role_bn')->nullable();
                    $table->text('bio_bn')->nullable();
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['team_members', 'people'] as $tableName) {
            if (Schema::hasTable($tableName)) {
                Schema::table($tableName, fn (Blueprint $t) => $t->dropColumn(['name_bn', 'role_bn', 'bio_bn']));
            }
        }
        Schema::dropIfExists('text_overrides');
    }
};
