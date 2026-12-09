<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gallery photographs stay in the CMS. The public “Inside the Unit”
 * block is off until an editor turns this on.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('care_units') || Schema::hasColumn('care_units', 'gallery_visible')) {
            return;
        }

        Schema::table('care_units', function (Blueprint $table): void {
            $table->boolean('gallery_visible')->default(false)->after('gallery');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('care_units') || ! Schema::hasColumn('care_units', 'gallery_visible')) {
            return;
        }

        Schema::table('care_units', function (Blueprint $table): void {
            $table->dropColumn('gallery_visible');
        });
    }
};
