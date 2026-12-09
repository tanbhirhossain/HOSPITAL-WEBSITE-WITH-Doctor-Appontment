<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Money taken at the desk for a doctor's visiting or reporting fee.
 *
 * One paid row per appointment. Voiding keeps the receipt for the
 * ledger and frees the appointment so the clerk can collect again.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_fee_collections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
            $table->foreignId('doctor_id')->constrained('doctors')->restrictOnDelete();
            $table->string('patient_name', 120);
            $table->string('phone', 30);
            $table->unsignedSmallInteger('serial')->nullable();
            $table->string('fee_type', 16);
            $table->decimal('amount', 10, 2);
            $table->decimal('discount', 10, 2)->default(0);
            $table->decimal('paid', 10, 2);
            $table->string('method', 16);
            $table->string('receipt_no', 32)->nullable()->unique();
            $table->string('status', 16);
            $table->foreignId('collected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('collected_at');
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->string('void_reason', 500)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['doctor_id', 'collected_at']);
            $table->index(['status', 'collected_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_fee_collections');
    }
};
