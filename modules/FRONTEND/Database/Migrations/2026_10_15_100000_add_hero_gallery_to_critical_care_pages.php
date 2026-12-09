<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('critical_care_pages')) {
            return;
        }

        Schema::table('critical_care_pages', function (Blueprint $table): void {
            if (! Schema::hasColumn('critical_care_pages', 'hero_gallery')) {
                $table->json('hero_gallery')->nullable()->after('hero_image');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('critical_care_pages') || ! Schema::hasColumn('critical_care_pages', 'hero_gallery')) {
            return;
        }

        Schema::table('critical_care_pages', function (Blueprint $table): void {
            $table->dropColumn('hero_gallery');
        });
    }
};
