<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The homepage headline was only ever a single global value in the
 * DOCTOR module's `page_sections` row, so every slide in the rotation
 * shared it. An editor adding a slide now also authors the heading that
 * appears while that slide is on screen; `highlight_text` marks the
 * phrase shown in brand red.
 *
 * Both columns are nullable: an untouched slide keeps rendering the
 * global hero copy exactly as before.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hero_slides', function (Blueprint $table): void {
            $table->string('heading_title')->nullable()->after('title');
            $table->string('highlight_text')->nullable()->after('heading_title');
        });
    }

    public function down(): void
    {
        Schema::table('hero_slides', function (Blueprint $table): void {
            $table->dropColumn(['heading_title', 'highlight_text']);
        });
    }
};
