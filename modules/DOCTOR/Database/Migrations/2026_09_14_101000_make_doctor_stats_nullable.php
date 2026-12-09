<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `doctors.rating` and `doctors.experience_years` shipped with non-null
 * defaults of 5.00 and 0. That forces every doctor to claim a perfect score
 * the moment the row is created — which is exactly the kind of invented
 * number the live site does not publish.
 *
 * Both become nullable so "we don't know yet" can stay unknown. The
 * frontend already guards on `v-if="doctor.rating"`, and DoctorPresenter
 * casts a null rating to null rather than to 0.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctors', function (Blueprint $table): void {
            $table->decimal('rating', 3, 2)->nullable()->default(null)->change();
            $table->unsignedSmallInteger('experience_years')->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        Schema::table('doctors', function (Blueprint $table): void {
            $table->decimal('rating', 3, 2)->nullable(false)->default(5.00)->change();
            $table->unsignedSmallInteger('experience_years')->nullable(false)->default(0)->change();
        });
    }
};
