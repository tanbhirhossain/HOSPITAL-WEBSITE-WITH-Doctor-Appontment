<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Visiting fee is the new-patient consultation charge. Reporting fee is
 * the follow-up / report visit. Existing consultation_fee values are
 * copied into visiting_fee so previously saved doctors keep their rate.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctors', function (Blueprint $table): void {
            $table->decimal('visiting_fee', 10, 2)->nullable()->after('consultation_fee');
            $table->decimal('reporting_fee', 10, 2)->nullable()->after('visiting_fee');
        });

        if (Schema::hasColumn('doctors', 'consultation_fee')) {
            DB::update('update doctors set visiting_fee = consultation_fee where visiting_fee is null and consultation_fee is not null');
        }
    }

    public function down(): void
    {
        Schema::table('doctors', function (Blueprint $table): void {
            $table->dropColumn(['visiting_fee', 'reporting_fee']);
        });
    }
};
