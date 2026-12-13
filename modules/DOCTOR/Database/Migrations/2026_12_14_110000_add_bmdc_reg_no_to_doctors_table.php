<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * BMDC registration number.
 *
 * The roster file carries this for every registered consultant and it was
 * being dropped on the floor: the importer only wrote the column when it
 * existed, and it never did. A BMDC number is how a patient verifies that a
 * consultant is actually registered with the Bangladesh Medical and Dental
 * Council, so it belongs on the public profile. Nullable — some visiting
 * consultants have not supplied one.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('doctors', 'bmdc_reg_no')) {
            return;
        }

        Schema::table('doctors', function (Blueprint $table): void {
            $table->string('bmdc_reg_no', 40)->nullable()->after('designation');
        });

        // A real expertise entry can be a full procedure name and the column
        // shipped as varchar(255). Widen it so a long one is never silently
        // truncated by SQLite/MySQL.
        Schema::table('doctor_expertises', function (Blueprint $table): void {
            $table->text('title')->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('doctors', 'bmdc_reg_no')) {
            return;
        }

        Schema::table('doctors', function (Blueprint $table): void {
            $table->dropColumn('bmdc_reg_no');
        });
    }
};
