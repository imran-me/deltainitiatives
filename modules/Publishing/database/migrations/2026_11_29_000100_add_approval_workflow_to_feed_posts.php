<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('feed_posts', function (Blueprint $table) {
            // draft -> pending -> approved | rejected. Rows created before this workflow are already live.
            $table->string('status', 20)->default('approved')->index();
            $table->unsignedBigInteger('submitted_by')->nullable()->index();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->text('review_note')->nullable();
        });

        DB::table('feed_posts')->update(['status' => 'approved']);
    }

    public function down(): void
    {
        Schema::table('feed_posts', function (Blueprint $table) {
            $table->dropColumn(['status', 'submitted_by', 'approved_by', 'approved_at', 'submitted_at', 'review_note']);
        });
    }
};
