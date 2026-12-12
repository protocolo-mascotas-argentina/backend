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
        Schema::create('pet_sightseeings', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('lost_pet_id')->unsigned();
            $table->bigInteger('seen_pet_id')->unsigned();
            $table->unsignedTinyInteger('match');
            $table->unsignedInteger('score');
            $table->unsignedInteger('distance')->nullable();
            $table->unsignedTinyInteger('version');
            $table->timestamps();

            $table->index(['lost_pet_id', 'seen_pet_id']);
            $table->foreign('lost_pet_id')->references('id')->on('lost_pets')->onDelete('cascade');
            $table->foreign('seen_pet_id')->references('id')->on('seen_pets')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pet_sightseeings');
    }
};
