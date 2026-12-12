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
            $table->datetime('reunited_at')->nullable();

            $table->unsignedBigInteger('reunited_pet_id')->nullable();
            $table->foreign('reunited_pet_id')->references('id')->on('reunited_pets');
        });
        Schema::table('found_pets', function (Blueprint $table) {
            $table->datetime('reunited_at')->nullable();

            $table->unsignedBigInteger('reunited_pet_id')->nullable();
            $table->foreign('reunited_pet_id')->references('id')->on('reunited_pets');
        });
        Schema::table('seen_pets', function (Blueprint $table) {
            $table->datetime('reunited_at')->nullable();

            $table->unsignedBigInteger('reunited_pet_id')->nullable();
            $table->foreign('reunited_pet_id')->references('id')->on('reunited_pets');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lost_pets', function (Blueprint $table) {
            $table->dropForeign(['reunited_pet_id']);
            $table->dropColumn(['reunited_pet_id', 'reunited_at']);
        });
        Schema::table('found_pets', function (Blueprint $table) {
            $table->dropForeign(['reunited_pet_id']);
            $table->dropColumn(['reunited_pet_id', 'reunited_at']);
        });
        Schema::table('seen_pets', function (Blueprint $table) {
            $table->dropForeign(['reunited_pet_id']);
            $table->dropColumn(['reunited_pet_id', 'reunited_at']);
        });
    }
};
