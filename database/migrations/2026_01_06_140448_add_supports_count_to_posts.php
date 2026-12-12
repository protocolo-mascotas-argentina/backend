<?php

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
        Schema::table('lost_pets', function (Blueprint $table) {
            $table->unsignedInteger('supports_count')->default(0);
        });

        Schema::table('found_pets', function (Blueprint $table) {
            $table->unsignedInteger('supports_count')->default(0);
        });

        Schema::table('seen_pets', function (Blueprint $table) {
            $table->unsignedInteger('supports_count')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lost_pets', function (Blueprint $table) {
            $table->dropColumn('supports_count');
        });

        Schema::table('found_pets', function (Blueprint $table) {
            $table->dropColumn('supports_count');
        });

        Schema::table('seen_pets', function (Blueprint $table) {
            $table->dropColumn('supports_count');
        });
    }
};
