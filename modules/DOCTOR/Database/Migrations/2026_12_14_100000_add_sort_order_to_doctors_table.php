<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Manual ordering for consultants.
 *
 * One number per doctor, not two. A department is displayed in its own
 * `departments.sort_order` and the doctors inside it in this column, so the
 * "all doctors" view is simply every department followed by its own doctors.
 * A second `order_by_all` column would have to be kept in sync with this one
 * by hand for no extra capability.
 *
 * Nullable on purpose: a doctor saved from the admin form without a position
 * falls back to the department's own order, then to their name, rather than
 * jumping to the top of the list as a 0 would.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Guarded because the roster importer adds the column itself when it
        // runs first on an existing install. Without this the migration fails
        // with "duplicate column name" on any database that has already been
        // imported, which would block the rest of a deploy.
        if (Schema::hasColumn('doctors', 'sort_order')) {
            return;
        }

        Schema::table('doctors', function (Blueprint $table): void {
            $table->unsignedInteger('sort_order')->nullable()->after('is_featured');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('doctors', 'sort_order')) {
            return;
        }

        Schema::table('doctors', function (Blueprint $table): void {
            $table->dropColumn('sort_order');
        });
    }
};
