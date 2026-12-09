<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additive only: JSON overlays for Bangla, per-centre page blocks,
     * and a centre_contents list table (same idea as department_contents).
     * Existing rows keep working with nulls.
     */
    public function up(): void
    {
        Schema::table('centres', function (Blueprint $table): void {
            if (! Schema::hasColumn('centres', 'payload')) {
                $table->json('payload')->nullable()->after('body');
            }
            if (! Schema::hasColumn('centres', 'translations')) {
                $table->json('translations')->nullable()->after('payload');
            }
        });

        Schema::table('critical_care_contents', function (Blueprint $table): void {
            if (! Schema::hasColumn('critical_care_contents', 'translations')) {
                $table->json('translations')->nullable()->after('meta');
            }
        });

        Schema::table('articles', function (Blueprint $table): void {
            if (! Schema::hasColumn('articles', 'translations')) {
                $table->json('translations')->nullable()->after('meta');
            }
        });

        Schema::table('department_contents', function (Blueprint $table): void {
            if (! Schema::hasColumn('department_contents', 'translations')) {
                $table->json('translations')->nullable()->after('body');
            }
        });

        Schema::table('departments', function (Blueprint $table): void {
            if (! Schema::hasColumn('departments', 'translations')) {
                $table->json('translations')->nullable()->after('short_description');
            }
        });

        if (! Schema::hasTable('centre_contents')) {
            Schema::create('centre_contents', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('centre_id')->constrained('centres')->cascadeOnDelete();
                $table->string('type', 40);
                $table->string('title');
                $table->text('body')->nullable();
                $table->string('icon', 40)->nullable();
                $table->string('image', 500)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->json('translations')->nullable();
                $table->timestamps();
                $table->index(['centre_id', 'type']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('centre_contents');

        foreach (['centres' => ['payload', 'translations'], 'critical_care_contents' => ['translations'], 'articles' => ['translations'], 'department_contents' => ['translations']] as $table => $columns) {
            Schema::table($table, function (Blueprint $blueprint) use ($table, $columns): void {
                $drop = array_values(array_filter($columns, fn (string $column): bool => Schema::hasColumn($table, $column)));
                if ($drop !== []) {
                    $blueprint->dropColumn($drop);
                }
            });
        }
    }
};
