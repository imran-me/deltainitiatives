<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Owner, 30 Nov 2026: no Director roles. These four were unfilled placeholders that still showed in site search.
 * Hidden, not deleted, and only if untouched (name = role, still "to be announced"). down() does nothing, so it
 * can't republish a role an admin has hidden. They can be published again in the admin.
 */
return new class extends Migration
{
    private const SLUGS = ['executive-director', 'director-of-research', 'director-of-innovation', 'director-of-policy'];

    public function up(): void
    {
        if (! Schema::hasTable('people') || ! Schema::hasColumns('people', ['slug', 'name', 'role', 'bio', 'is_published'])) {
            return;
        }

        DB::table('people')->whereIn('slug', self::SLUGS)
            ->whereColumn('name', 'role')
            ->where('bio', 'like', '%Appointment to be announced%')
            ->update(['is_published' => false]);
    }

    public function down(): void {}
};
