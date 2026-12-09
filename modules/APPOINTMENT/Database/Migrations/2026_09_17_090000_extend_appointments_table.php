<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Appointments grow from "a request with a time string" into a booking
 * against a generated slot, so they can be confirmed, rejected and
 * cancelled and so capacity can be counted per slot.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->foreignId('doctor_schedule_id')
                ->nullable()
                ->after('doctor_id')
                ->constrained('doctor_schedules')
                ->nullOnDelete();

            $table->foreignId('department_id')
                ->nullable()
                ->after('doctor_schedule_id')
                ->constrained('departments')
                ->nullOnDelete();

            // The generated slot this booking occupies. Kept alongside the
            // existing appointment_time, which the profile form still sends.
            $table->time('slot_start')->nullable()->after('appointment_time');
            $table->time('slot_end')->nullable()->after('slot_start');

            $table->text('rejection_reason')->nullable()->after('notes');
            $table->timestamp('confirmed_at')->nullable()->after('rejection_reason');
            $table->timestamp('rejected_at')->nullable()->after('confirmed_at');
            $table->timestamp('cancelled_at')->nullable()->after('rejected_at');

            $table->index(['doctor_id', 'appointment_date', 'slot_start'], 'appointments_slot_lookup');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropIndex('appointments_slot_lookup');
            $table->dropConstrainedForeignId('doctor_schedule_id');
            $table->dropConstrainedForeignId('department_id');
            $table->dropColumn([
                'slot_start',
                'slot_end',
                'rejection_reason',
                'confirmed_at',
                'rejected_at',
                'cancelled_at',
            ]);
        });
    }
};
