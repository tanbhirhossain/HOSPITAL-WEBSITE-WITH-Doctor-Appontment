<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The repeatable content blocks a department page renders beneath its
 * heading: key services, common conditions, health packages and FAQs.
 *
 * `page_sections` (DOCTOR module) only carries a heading, some copy and two
 * buttons, so it cannot hold these lists. Rather than widen that table,
 * this module owns them — one row per bullet, tagged by `type`, which keeps
 * four lists in a single table and a single admin screen.
 *
 * `title` holds the bullet text, or the question for a FAQ.
 * `body`   holds the answer for a FAQ, and is null for the other types.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('department_contents', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('department_id')
                ->constrained('departments')
                ->cascadeOnDelete();

            $table->enum('type', ['service', 'condition', 'package', 'faq'])->index();
            $table->string('title');
            $table->text('body')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['department_id', 'type', 'sort_order'], 'department_content_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('department_contents');
    }
};
