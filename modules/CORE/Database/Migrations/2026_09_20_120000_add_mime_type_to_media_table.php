<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Spatie writes mime_type on every insert. The original create missed
 * the column, so uploads 500'd with "table media has no column named
 * mime_type". Fresh installs get it from the create migration; this
 * patch covers databases that already ran that one.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('media') || Schema::hasColumn('media', 'mime_type')) {
            return;
        }

        Schema::table('media', function (Blueprint $table): void {
            $table->string('mime_type')->nullable()->after('file_name');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('media') || ! Schema::hasColumn('media', 'mime_type')) {
            return;
        }

        Schema::table('media', function (Blueprint $table): void {
            $table->dropColumn('mime_type');
        });
    }
};
