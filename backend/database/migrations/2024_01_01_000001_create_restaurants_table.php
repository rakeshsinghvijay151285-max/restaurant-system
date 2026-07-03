<?php

/**
 * Migration: Create restaurants table
 *
 * Stores restaurant master data: name, address, contact, operating hours,
 * and S3 image paths for logo and cover. Used for both online and offline booking.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('restaurants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('address');
            $table->string('city');
            $table->string('state')->nullable();
            $table->string('country', 2)->default('IN');
            $table->string('postal_code', 20)->nullable();
            $table->string('phone', 20);
            $table->string('email');
            $table->string('logo')->nullable()->comment('S3 key/path');
            $table->string('cover_image')->nullable()->comment('S3 key/path');
            $table->time('opening_time');
            $table->time('closing_time');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('restaurants');
    }
};
