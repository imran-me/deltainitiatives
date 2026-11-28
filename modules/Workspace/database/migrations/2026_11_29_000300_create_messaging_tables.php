<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('channels', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('type', 20)->default('channel'); // channel | direct
            $table->string('audience', 20)->default('members'); // members | all | role
            $table->string('audience_role', 40)->nullable();
            $table->string('dm_key', 40)->nullable()->unique();
            $table->string('description')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('channel_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('channel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_member')->default(true); // false = read-state row only (open / role channels)
            $table->timestamp('last_read_at')->nullable();
            $table->timestamps();
            $table->unique(['channel_id', 'user_id']);
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('channel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->unsignedBigInteger('attachment_size')->nullable();
            $table->timestamp('edited_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
            $table->index(['channel_id', 'id']);
        });

        // Default channels. General is open to everyone with messaging access and
        // Board to the Board of Directors role, so neither needs member rows.
        $now = now();
        DB::table('channels')->insert([
            ['name' => 'Board', 'slug' => 'board', 'type' => 'channel', 'audience' => 'role', 'audience_role' => 'board_director',
                'description' => 'Private channel for the Board of Directors.', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'General', 'slug' => 'general', 'type' => 'channel', 'audience' => 'all', 'audience_role' => null,
                'description' => 'Everyone in the workspace.', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
        Schema::dropIfExists('channel_members');
        Schema::dropIfExists('channels');
    }
};
