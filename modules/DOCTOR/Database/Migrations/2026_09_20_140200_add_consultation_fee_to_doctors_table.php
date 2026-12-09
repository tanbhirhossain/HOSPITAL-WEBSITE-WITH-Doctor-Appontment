<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Optional consultation fee. The doctor-wise report uses it for an
 * expected-collection figure; it is not a billing ledger.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctors', function (Blueprint $table): void {
            $table->decimal('consultation_fee', 10, 2)->nullable()->after('location');
        });
    }

    public function down(): void
    {
        Schema::table('doctors', function (Blueprint $table): void {
            $table->dropColumn('consultation_fee');
        });
    }
};
