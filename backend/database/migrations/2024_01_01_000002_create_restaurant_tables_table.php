<?php

/**
 * Migration: Create restaurant_tables (physical tables for dine-in)
 *
 * Each restaurant has multiple tables with capacity. Used for table booking.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurant_tables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->string('name'); // e.g. "Table 1", "VIP A"
            $table->unsignedTinyInteger('capacity');
            $table->unsignedTinyInteger('min_capacity')->default(1);
            $table->boolean('is_available')->default(true);
            $table->unsignedSmallInteger('position_x')->nullable();
            $table->unsignedSmallInteger('position_y')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_tables');
    }
};
