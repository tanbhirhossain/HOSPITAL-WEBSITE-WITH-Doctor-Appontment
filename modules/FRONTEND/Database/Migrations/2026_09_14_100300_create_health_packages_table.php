<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Health checkup packages. The public page lets a visitor switch between
 * weekly / monthly / yearly pricing, so each period gets its own column
 * and the row stays a single card.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('health_packages', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->text('summary')->nullable();
            $table->string('icon')->nullable();
            $table->decimal('weekly_price', 10, 2)->nullable();
            $table->decimal('monthly_price', 10, 2)->nullable();
            $table->decimal('yearly_price', 10, 2)->nullable();
            $table->string('link_url')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('health_packages');
    }
};
