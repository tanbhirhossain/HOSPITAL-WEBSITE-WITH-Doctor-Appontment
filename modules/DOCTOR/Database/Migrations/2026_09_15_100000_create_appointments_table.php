<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Appointment requests submitted from a doctor's public profile.
 *
 * Deliberately loose: `doctor_id` is nullable and nullOnDelete, and the
 * date/time are stored as given. This table records *requests* — the
 * four-step form is not a live calendar and must not imply a confirmed
 * booking. Every row lands with status `pending` for the hospital to
 * confirm by phone.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
            $table->string('name', 120);
            $table->string('phone', 30);
            $table->string('email', 150)->nullable();
            $table->string('consultation_type', 20)->default('in_person');
            $table->date('appointment_date');
            $table->string('appointment_time', 20);
            $table->string('patient_type', 20)->default('new');
            $table->string('status', 20)->default('pending');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['doctor_id', 'appointment_date'], 'appointments_doctor_date_index');
            $table->index('status', 'appointments_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
