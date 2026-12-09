<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Three (or more) emergency desks on /emergency — ambulance, ER, hotline.
 * The homepage “Emergency Call” tile points here instead of a raw tel: link.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emergency_services', function (Blueprint $table): void {
            $table->id();
            $table->string('kicker')->nullable();
            $table->string('title');
            $table->string('phone')->nullable();
            $table->text('summary')->nullable();
            $table->string('image')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });

        if (DB::table('emergency_services')->count() === 0) {
            $now = now();

            DB::table('emergency_services')->insert([
                [
                    'kicker' => 'Rapid response',
                    'title' => 'Ambulance',
                    'phone' => '+8801409961020',
                    'summary' => 'A dedicated ambulance is dispatched the moment you call. Clinical crew on board, tracked in real time, and routed straight to the AMZ emergency bay.',
                    'image' => '/assets/images/hero-care.jpg',
                    'sort_order' => 1,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'kicker' => 'Trauma & acute care',
                    'title' => 'Emergency Room',
                    'phone' => '+8801847331047',
                    'summary' => 'The Emergency Room is staffed around the clock by physicians, nurses and critical-care specialists. Walk in, or we will meet you at the bay.',
                    'image' => '/assets/images/news-theatre.jpg',
                    'sort_order' => 2,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'kicker' => 'Always answered',
                    'title' => '24/7 Hotline',
                    'phone' => '10699',
                    'summary' => 'One number for the hospital. Operators connect you to ambulance dispatch, the emergency desk or a consultant — without the runaround.',
                    'image' => '/assets/images/hero-hospital.jpg',
                    'sort_order' => 3,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }

        if (Schema::hasTable('quick_actions')) {
            DB::table('quick_actions')
                ->where('url', 'like', 'tel:%')
                ->where(function ($query): void {
                    $query->where('label', 'like', '%Emergency%')
                        ->orWhere('label', 'like', '%emergency%');
                })
                ->update(['url' => '/emergency']);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('emergency_services');
    }
};
