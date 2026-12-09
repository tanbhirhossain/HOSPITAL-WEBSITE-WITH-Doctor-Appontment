<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Extra fields the health-library hub and article page need.
     *
     * `category` is the pill on the card / byline. `meta` holds the hub
     * format (guide | video | article), icons, duration and reviewer.
     */
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table): void {
            $table->string('category')->nullable()->after('author');
            $table->json('meta')->nullable()->after('category');
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table): void {
            $table->dropColumn(['category', 'meta']);
        });
    }
};
