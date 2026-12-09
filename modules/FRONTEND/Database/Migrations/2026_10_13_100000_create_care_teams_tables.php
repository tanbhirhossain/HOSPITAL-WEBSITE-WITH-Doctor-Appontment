<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Named teams belong to one care unit. Members belong to one team.
 * Additive: existing `care_units.team_roles` JSON stays as the hub chips.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('care_teams')) {
            Schema::create('care_teams', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('care_unit_id')->constrained('care_units')->cascadeOnDelete();
                $table->string('slug');
                $table->string('title');
                $table->text('lead')->nullable();
                $table->string('initials', 8)->nullable();
                $table->string('action_label')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['care_unit_id', 'slug']);
                $table->index(['care_unit_id', 'is_active', 'sort_order']);
            });
        }

        if (! Schema::hasTable('care_team_members')) {
            Schema::create('care_team_members', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('care_team_id')->constrained('care_teams')->cascadeOnDelete();
                $table->string('name');
                $table->string('role')->nullable();
                $table->string('qualification')->nullable();
                $table->text('bio')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['care_team_id', 'is_active', 'sort_order']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('care_team_members');
        Schema::dropIfExists('care_teams');
    }
};
