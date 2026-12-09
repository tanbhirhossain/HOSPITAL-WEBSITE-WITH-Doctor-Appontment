<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Extra structured copy (cards, chips, FAQs) and per-locale overrides
     * so About / Centres / Critical Care chrome can be edited without a deploy.
     */
    public function up(): void
    {
        Schema::table('page_sections', function (Blueprint $table): void {
            if (! Schema::hasColumn('page_sections', 'payload')) {
                $table->json('payload')->nullable()->after('image');
            }
            if (! Schema::hasColumn('page_sections', 'translations')) {
                $table->json('translations')->nullable()->after('payload');
            }
        });
    }

    public function down(): void
    {
        Schema::table('page_sections', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('page_sections', 'payload') ? 'payload' : null,
                Schema::hasColumn('page_sections', 'translations') ? 'translations' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
