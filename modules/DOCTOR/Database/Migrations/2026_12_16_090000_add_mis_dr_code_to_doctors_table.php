<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MIS doctor code.
 *
 * The hospital's management information system identifies each consultant by
 * a short code (A00001, Z00020). It is a different identifier from the BMDC
 * registration number: BMDC is the council's own register, this is AMZ's
 * internal key for the same person, and staff reconcile the two when they
 * pull reports out of MIS.
 *
 * Nullable and free of constraints on purpose. The source file lists a code
 * for most consultants but not all, and four of the codes it does carry are
 * lowercase (h00012) - they are stored exactly as issued rather than
 * normalised, because the code has to match what MIS holds.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('doctors', 'mis_dr_code')) {
            return;
        }

        Schema::table('doctors', function (Blueprint $table): void {
            $table->string('mis_dr_code', 20)->nullable()->after('bmdc_reg_no');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('doctors', 'mis_dr_code')) {
            return;
        }

        Schema::table('doctors', function (Blueprint $table): void {
            $table->dropColumn('mis_dr_code');
        });
    }
};
