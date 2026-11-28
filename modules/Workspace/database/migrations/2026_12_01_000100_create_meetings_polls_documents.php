<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meetings', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->timestamp('starts_at')->index();
            $table->timestamp('ends_at')->nullable();
            $table->string('location')->nullable();
            $table->string('online_url', 500)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('reminded_at')->nullable();
            $table->text('minutes')->nullable();
            $table->unsignedBigInteger('minutes_by')->nullable();
            $table->timestamp('minutes_at')->nullable();
            $table->timestamps();
        });

        Schema::create('meeting_invitees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('rsvp', 10)->nullable(); // yes | no | maybe
            $table->timestamp('responded_at')->nullable();
            $table->unique(['meeting_id', 'user_id']);
        });

        Schema::create('meeting_agenda_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->unsignedInteger('position')->default(0);
        });

        Schema::create('meeting_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->unsignedBigInteger('assignee_id')->nullable();
            $table->date('due_date')->nullable();
            $table->unsignedBigInteger('task_id')->nullable();
        });

        Schema::create('polls', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('type', 12)->default('resolution'); // resolution | poll
            $table->json('options');
            $table->string('audience', 10)->default('role'); // role | users
            $table->string('audience_role', 40)->nullable();
            $table->timestamp('deadline_at')->index();
            $table->unsignedInteger('quorum')->default(0);
            $table->timestamp('closed_at')->nullable();
            $table->json('result')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('poll_voters', function (Blueprint $table) {
            $table->foreignId('poll_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['poll_id', 'user_id']);
        });

        Schema::create('poll_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poll_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('choice');
            $table->timestamps();
            $table->unique(['poll_id', 'user_id']);
        });

        Schema::create('doc_folders', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedBigInteger('parent_id')->nullable()->index();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('folder_id')->nullable()->index();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('visibility', 10)->default('everyone'); // everyone | board | users
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('document_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('path');
            $table->string('name');
            $table->unsignedBigInteger('size')->default(0);
            $table->string('note')->nullable();
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->timestamps();
        });

        Schema::create('document_viewers', function (Blueprint $table) {
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['document_id', 'user_id']);
        });

        Schema::create('document_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->string('linkable_type', 20); // task | meeting
            $table->unsignedBigInteger('linkable_id');
            $table->unique(['document_id', 'linkable_type', 'linkable_id']);
        });
    }

    public function down(): void
    {
        foreach (['document_links', 'document_viewers', 'document_versions', 'documents', 'doc_folders', 'poll_votes', 'poll_voters', 'polls', 'meeting_actions', 'meeting_agenda_items', 'meeting_invitees', 'meetings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
