<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A serial is the queue number the front desk issues when a booking is
 * approved. It is unique per doctor per day among currently issued
 * numbers. Cancelled and rejected rows clear the column so the number
 * can be reused; there is no unique index, because history may briefly
 * share a value while a row is being updated.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->unsignedSmallInteger('serial')->nullable()->after('status');
            $table->string('serial_mode', 16)->nullable()->after('serial');

            $table->index(['doctor_id', 'appointment_date', 'serial'], 'appointments_serial_lookup');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropIndex('appointments_serial_lookup');
            $table->dropColumn(['serial', 'serial_mode']);
        });
    }
};
