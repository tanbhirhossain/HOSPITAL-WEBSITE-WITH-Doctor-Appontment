<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the two columns the reference project keeps on its timetable rows.
 *
 * `slot_duration` is the shift's own consultation length. It is a default,
 * not a straitjacket: the booking form may still ask for a coarser
 * interval, and Modules\APPOINTMENT\Support\IntervalPolicy decides which
 * intervals are offered. The reference project stored this column but
 * never read it - it hardcoded `$duration = 15` in two methods - so the
 * value was decorative. Here SlotService reads it.
 *
 * `location` lets a doctor consult from a different room or centre on
 * different days, which the public profile surfaces per shift.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctor_schedules', function (Blueprint $table): void {
            if (! Schema::hasColumn('doctor_schedules', 'slot_duration')) {
                $table->unsignedSmallInteger('slot_duration')->default(15)->after('end_time');
            }

            if (! Schema::hasColumn('doctor_schedules', 'location')) {
                $table->string('location')->nullable()->after('slot_duration');
            }
        });
    }

    public function down(): void
    {
        Schema::table('doctor_schedules', function (Blueprint $table): void {
            if (Schema::hasColumn('doctor_schedules', 'location')) {
                $table->dropColumn('location');
            }

            if (Schema::hasColumn('doctor_schedules', 'slot_duration')) {
                $table->dropColumn('slot_duration');
            }
        });
    }
};
