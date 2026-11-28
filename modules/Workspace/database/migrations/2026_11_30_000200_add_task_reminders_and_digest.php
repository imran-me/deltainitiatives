<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->date('due_reminded_on')->nullable();
            $table->date('overdue_reminded_on')->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            // Off by default: outgoing mail is not configured on every install.
            $table->boolean('digest_email')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('digest_email'));
        Schema::table('tasks', fn (Blueprint $t) => $t->dropColumn(['due_reminded_on', 'overdue_reminded_on']));
    }
};
