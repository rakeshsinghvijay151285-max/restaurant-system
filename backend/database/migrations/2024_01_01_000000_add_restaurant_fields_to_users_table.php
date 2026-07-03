<?php

/**
 * Migration: Add restaurant-specific fields to users table
 *
 * Assumes default users table exists (Laravel auth). Adds phone, avatar (S3), role.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->after('email');
            $table->string('avatar')->nullable()->after('password')->comment('S3 key/path');
            $table->enum('role', ['customer', 'restaurant_admin', 'delivery_partner', 'super_admin'])
                ->default('customer')->after('avatar');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'avatar', 'role']);
        });
    }
};
