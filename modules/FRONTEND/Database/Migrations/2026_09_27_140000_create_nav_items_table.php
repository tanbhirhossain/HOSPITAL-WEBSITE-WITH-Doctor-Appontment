<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nav_items', function (Blueprint $table): void {
            $table->id();
            $table->string('label', 80);
            $table->string('label_bn', 80)->nullable();
            $table->string('url', 500);
            $table->string('mega_type', 40)->nullable();
            $table->unsignedTinyInteger('per_page')->default(8);
            $table->string('description', 240)->nullable();
            $table->string('description_bn', 240)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();

        DB::table('nav_items')->insert([
            [
                'label' => 'Doctors',
                'label_bn' => 'ডাক্তার',
                'url' => '/find-doctor',
                'mega_type' => 'doctors',
                'per_page' => 8,
                'description' => 'Browse consultants and book a visit.',
                'description_bn' => 'বিশেষজ্ঞ দেখুন এবং অ্যাপয়েন্টমেন্ট নিন।',
                'sort_order' => 10,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'label' => 'Departments',
                'label_bn' => 'বিভাগ',
                'url' => '/departments',
                'mega_type' => 'departments',
                'per_page' => 8,
                'description' => 'Every specialty, in one place.',
                'description_bn' => 'সব বিশেষজ্ঞ বিভাগ এক জায়গায়।',
                'sort_order' => 20,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'label' => 'About',
                'label_bn' => 'আমাদের কথা',
                'url' => '/about',
                'mega_type' => null,
                'per_page' => 8,
                'description' => null,
                'description_bn' => null,
                'sort_order' => 30,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'label' => 'Blogs',
                'label_bn' => 'ব্লগ',
                'url' => '/blogs',
                'mega_type' => 'blogs',
                'per_page' => 6,
                'description' => 'Guides and stories from AMZ clinicians.',
                'description_bn' => 'এএমজেড চিকিৎসকদের গাইড ও গল্প।',
                'sort_order' => 40,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('nav_items');
    }
};
