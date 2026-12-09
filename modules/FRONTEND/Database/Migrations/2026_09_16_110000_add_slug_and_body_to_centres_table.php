<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Centres graduate from being homepage cards to having their own pages,
 * so they need a slug to route by and a body to render on that page.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('centres', function (Blueprint $table): void {
            $table->string('slug')->nullable()->after('title');
            $table->text('body')->nullable()->after('description');
            $table->unique('slug');
        });
    }

    public function down(): void
    {
        Schema::table('centres', function (Blueprint $table): void {
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'body']);
        });
    }
};
