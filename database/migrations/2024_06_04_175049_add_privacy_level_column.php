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
            $table->unsignedTinyInteger('privacy_level')->default(2);
        });
        Schema::table('found_pets', function (Blueprint $table) {
            $table->unsignedTinyInteger('privacy_level')->default(2);
        });
        Schema::table('seen_pets', function (Blueprint $table) {
            $table->unsignedTinyInteger('privacy_level')->default(2);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
