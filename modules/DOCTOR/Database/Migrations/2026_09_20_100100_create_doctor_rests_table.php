<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Periods a doctor is not consulting at all: annual leave, emergency,
 * public holiday, Hajj, Umrah, time abroad.
 *
 * This is the piece the booking calendar was missing. Schedules say when a
 * doctor *normally* works; without this table there was no way to say
 * "except next week" - a doctor on a fortnight's leave still showed as
 * bookable every day.
 *
 * `type` is a string rather than an enum on purpose. The reference project
 * used `enum(...)`, which needs a migration every time HR invents a new
 * kind of absence. The allowed values live on the model and are enforced
 * in the FormRequest instead.
 *
 * A row with a null `end_date` is an open-ended absence;
 * DoctorRest::coversDate() treats it as covering its start date onward.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_rests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('doctor_id')->constrained('doctors')->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('type')->default('leave');
            $table->string('reason')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['doctor_id', 'start_date', 'end_date'], 'doctor_rests_coverage_index');
            $table->index(['doctor_id', 'is_active'], 'doctor_rests_active_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_rests');
    }
};
