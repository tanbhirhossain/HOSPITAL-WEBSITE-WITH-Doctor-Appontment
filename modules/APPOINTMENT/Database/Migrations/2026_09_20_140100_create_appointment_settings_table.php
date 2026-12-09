<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One-row desk policy: how serials are issued unless a clerk overrides
 * it on the confirmation dialog.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('serial_mode', 16)->default('auto');
            $table->unsignedSmallInteger('serial_start')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_settings');
    }
};
