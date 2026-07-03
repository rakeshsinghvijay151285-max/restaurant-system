<?php

/**
 * Migration: Bookings and booking_table pivot
 *
 * Bookings can be online or offline; each booking can have multiple tables (pivot).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('booking_type', ['online', 'offline']);
            $table->date('booking_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedTinyInteger('guest_count');
            $table->enum('status', ['pending', 'confirmed', 'cancelled', 'completed'])->default('pending');
            $table->text('special_requests')->nullable();
            $table->string('source', 50)->default('web')->comment('web, app, walk_in');
            $table->timestamps();

            $table->index(['restaurant_id', 'booking_date', 'status']);
        });

        Schema::create('booking_table', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('restaurant_table_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['booking_id', 'restaurant_table_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_table');
        Schema::dropIfExists('bookings');
    }
};
