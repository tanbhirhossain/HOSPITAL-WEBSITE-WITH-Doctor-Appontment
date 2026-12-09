<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Listing page (one row) and each care unit (ICU, CCU, …).
     * Image path columns are nullable URL fallbacks — uploads go through
     * Spatie media. `translations` holds the Bangla overlay.
     */
    public function up(): void
    {
        if (! Schema::hasTable('critical_care_pages')) {
            Schema::create('critical_care_pages', function (Blueprint $table): void {
                $table->id();

                $table->string('hero_tagline')->nullable();
                $table->string('hero_title');
                $table->text('hero_description')->nullable();
                $table->string('hero_image')->nullable();
                $table->string('hero_badge_title')->nullable();
                $table->string('hero_badge_subtitle')->nullable();
                $table->json('hero_pills')->nullable();
                $table->json('hero_highlights')->nullable();

                $table->string('features_tagline')->nullable();
                $table->string('features_title')->nullable();
                $table->text('features_description')->nullable();
                $table->json('feature_cards')->nullable();

                $table->string('units_tagline')->nullable();
                $table->string('units_title')->nullable();
                $table->text('units_description')->nullable();

                $table->string('journey_tagline')->nullable();
                $table->string('journey_title')->nullable();
                $table->text('journey_description')->nullable();
                $table->json('journey_steps')->nullable();

                $table->string('emergency_banner_title')->nullable();
                $table->string('emergency_banner_phone')->nullable();
                $table->string('footer_cta_title')->nullable();
                $table->text('footer_cta_description')->nullable();
                $table->string('footer_cta_primary_btn_text')->nullable();
                $table->string('footer_cta_primary_btn_link')->nullable();

                $table->json('translations')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('care_units')) {
            Schema::create('care_units', function (Blueprint $table): void {
                $table->id();
                $table->string('slug')->unique();
                $table->string('title');
                $table->text('short_description')->nullable();
                $table->string('card_image')->nullable();

                $table->string('hero_title')->nullable();
                $table->text('hero_description')->nullable();
                $table->string('hero_image')->nullable();
                $table->string('hero_badge_title')->nullable();
                $table->string('hero_badge_subtitle')->nullable();
                $table->json('hero_pills')->nullable();

                $table->string('overview_tagline')->nullable();
                $table->string('overview_quote')->nullable();
                $table->longText('overview_content')->nullable();
                $table->string('overview_banner_image')->nullable();
                $table->string('overview_banner_title')->nullable();
                $table->json('overview_highlights')->nullable();
                $table->json('feature_cards')->nullable();

                $table->string('process_tagline')->nullable();
                $table->string('process_title')->nullable();
                $table->json('process_steps')->nullable();

                $table->string('team_section_title')->nullable();
                $table->string('team_badge_text')->nullable();
                $table->json('team_roles')->nullable();

                $table->json('gallery')->nullable();

                $table->string('assistance_title')->nullable();
                $table->string('assistance_image')->nullable();
                $table->json('assistances')->nullable();

                $table->string('faq_title')->nullable();
                $table->json('faqs')->nullable();

                $table->string('cta_title')->nullable();
                $table->text('cta_description')->nullable();

                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->json('translations')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('care_units');
        Schema::dropIfExists('critical_care_pages');
    }
};
