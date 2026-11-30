<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Messenger round (owner, 1 Dec 2026): reactions, replies, forwarding, pinned messages / chats, group delete (soft). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_reactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('message_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('reaction', 20); // key from Message::REACTIONS, never raw input
            $t->timestamps();
            $t->unique(['message_id', 'user_id']); // one reaction per person, like Messenger
        });

        Schema::table('messages', function (Blueprint $t) {
            $t->unsignedBigInteger('reply_to_id')->nullable();
            $t->boolean('is_forwarded')->default(false);
            $t->timestamp('pinned_at')->nullable();
            $t->unsignedBigInteger('pinned_by')->nullable();
        });

        Schema::table('channel_members', function (Blueprint $t) {
            $t->timestamp('pinned_at')->nullable();
            $t->unsignedBigInteger('last_read_id')->nullable(); // exact read position; null = use last_read_at (older rows)
        });
        Schema::table('channels', fn (Blueprint $t) => $t->softDeletes());
    }

    public function down(): void
    {
        Schema::dropIfExists('message_reactions');
        Schema::table('messages', fn (Blueprint $t) => $t->dropColumn(['reply_to_id', 'is_forwarded', 'pinned_at', 'pinned_by']));
        Schema::table('channel_members', fn (Blueprint $t) => $t->dropColumn(['pinned_at', 'last_read_id']));
        Schema::table('channels', fn (Blueprint $t) => $t->dropSoftDeletes());
    }
};
