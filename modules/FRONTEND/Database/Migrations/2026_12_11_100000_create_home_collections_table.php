<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Home sample collection requests.
 *
 * A row is a request from the public form: someone asked for a
 * phlebotomist to come to their address. It starts `pending` and is moved
 * on by the hospital. Kept separate from `appointments` because a home
 * visit has an address and a collection window rather than a doctor and a
 * slot, and it must not consume doctor availability.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('home_collections')) {
            return;
        }

        Schema::create('home_collections', function (Blueprint $table): void {
            $table->id();
            // Nullable at insert time: the reference embeds the row id, so
            // it is written in a second statement inside the same transaction.
            $table->string('reference', 24)->nullable()->unique();

            // Patient
            $table->string('name', 120);
            $table->string('phone', 30);
            $table->string('email', 150)->nullable();
            $table->unsignedTinyInteger('age')->nullable();
            $table->string('gender', 20)->nullable();

            // Where to come
            $table->text('address');
            $table->string('area', 120)->nullable();
            $table->string('city', 80)->default('Dhaka');

            // When to come
            $table->date('preferred_date');
            $table->string('preferred_slot', 40);

            // What for
            $table->string('test_type', 80)->nullable();
            $table->text('notes')->nullable();

            // Lifecycle
            $table->string('status', 20)->default('pending')->index();
            $table->text('admin_note')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->unsignedInteger('assigned_to')->nullable();

            // When each notification actually went out. Null means it was
            // logged but not delivered, which is what the local mail driver
            // and a missing SMS gateway look like.
            $table->timestamp('notified_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('patient_notified_at')->nullable();

            // Who moved it and from where, so a disputed status is answerable.
            $table->unsignedBigInteger('handled_by')->nullable();
            $table->string('source', 20)->default('web');

            $table->timestamps();

            $table->index(['preferred_date', 'preferred_slot']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('home_collections');
    }
};
