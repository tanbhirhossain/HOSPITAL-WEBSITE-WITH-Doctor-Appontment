<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gender, so the find-a-doctor page can offer the filter the design calls
 * for.
 *
 * Nullable on purpose: the live site does not publish it, so none of the
 * seeded consultants have a value. The filter therefore starts out honest
 * — "Male" returns nothing until someone records it from the admin panel,
 * rather than showing a fabricated split.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctors', function (Blueprint $table): void {
            $table->string('gender', 16)->nullable()->after('designation');
        });
    }

    public function down(): void
    {
        Schema::table('doctors', function (Blueprint $table): void {
            $table->dropColumn('gender');
        });
    }
};
