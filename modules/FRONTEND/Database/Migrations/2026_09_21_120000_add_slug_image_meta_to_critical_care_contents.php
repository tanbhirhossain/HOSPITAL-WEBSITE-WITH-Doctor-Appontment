<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Unit pages (ICU, CCU, …) hang off the same table as the listing
     * cards. `slug` is the public URL, `image` is the card/hero photo,
     * `meta` holds the extra blocks the single page renders.
     */
    public function up(): void
    {
        Schema::table('critical_care_contents', function (Blueprint $table): void {
            $table->string('slug')->nullable()->after('title');
            $table->string('image')->nullable()->after('body');
            $table->json('meta')->nullable()->after('image');
        });
    }

    public function down(): void
    {
        Schema::table('critical_care_contents', function (Blueprint $table): void {
            $table->dropColumn(['slug', 'image', 'meta']);
        });
    }
};
