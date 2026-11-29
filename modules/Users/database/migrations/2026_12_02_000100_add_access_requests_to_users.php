<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Self-registration with approval: a person signs up with their own password, the
 * account stays inactive ("pending") until an Admin / Super Admin approves it.
 * Every existing account is already approved.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('approval_status', 20)->default('approved')->after('is_active');
            $table->string('requested_role', 40)->nullable()->after('approval_status');
            $table->string('request_note', 500)->nullable()->after('requested_role');
            $table->foreignId('reviewed_by')->nullable()->after('request_note')->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
            $table->string('review_note', 500)->nullable()->after('reviewed_at');
            $table->index('approval_status');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropIndex(['approval_status']);
            $table->dropColumn(['approval_status', 'requested_role', 'request_note', 'reviewed_at', 'review_note']);
        });
    }
};
