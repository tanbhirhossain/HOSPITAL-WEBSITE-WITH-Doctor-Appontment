<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Content for the /critical-care page.
     *
     * Shaped like `department_contents` but standalone, because critical
     * care is a service rather than a department and has no department row
     * to hang off.
     */
    public function up(): void
    {
        Schema::create('critical_care_contents', function (Blueprint $table): void {
            $table->id();
            // 'moment' | 'level' | 'step' | 'faq'
            $table->string('type')->index();
            $table->string('number')->nullable();   // '01', '02 · FEATURED UNIT'
            $table->string('title');
            $table->string('lead')->nullable();     // small caps label above title
            $table->text('body')->nullable();
            $table->string('action_text')->nullable();
            $table->string('action_url')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['type', 'is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('critical_care_contents');
    }
};
