<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lost_pets', function (Blueprint $table) {
            $table->unsignedTinyInteger('privacy_level')->default(3)->change();
        });
        Schema::table('found_pets', function (Blueprint $table) {
            $table->unsignedTinyInteger('privacy_level')->default(3)->change();
        });
        Schema::table('seen_pets', function (Blueprint $table) {
            $table->unsignedTinyInteger('privacy_level')->default(3)->change();
        });
    }

    public function down(): void
    {
        Schema::table('lost_pets', function (Blueprint $table) {
            $table->unsignedTinyInteger('privacy_level')->default(2)->change();
        });
        Schema::table('found_pets', function (Blueprint $table) {
            $table->unsignedTinyInteger('privacy_level')->default(2)->change();
        });
        Schema::table('seen_pets', function (Blueprint $table) {
            $table->unsignedTinyInteger('privacy_level')->default(2)->change();
        });
    }
};
