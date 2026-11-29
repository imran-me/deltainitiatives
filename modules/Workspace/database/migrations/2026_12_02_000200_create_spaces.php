<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Group spaces: one team (e.g. "Board of Founders") = its own group chat + its own task board,
 * kept in step with one member list.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spaces', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80);
            $t->string('description', 300)->nullable();
            $t->string('color', 20)->default('indigo');
            $t->foreignId('channel_id')->nullable()->constrained('channels')->nullOnDelete();
            $t->foreignId('board_id')->nullable()->constrained('boards')->nullOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('archived_at')->nullable();
            $t->timestamps();
        });

        Schema::create('space_members', function (Blueprint $t) {
            $t->foreignId('space_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->boolean('is_lead')->default(false);
            $t->timestamps();
            $t->primary(['space_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('space_members');
        Schema::dropIfExists('spaces');
    }
};
