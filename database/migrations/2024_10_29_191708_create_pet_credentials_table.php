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
        Schema::create('pet_credentials', function (Blueprint $table) {
            $table->id();
            $table->string('token', 32)->unique();
            $table->char('card_type', 1); // Private, Shared
            $table->char('species')->index();
            $table->char('gender')->index();
            $table->string('pet_name');
            $table->dateTime('joined_at');
            $table->dateTime('registered_at');
            $table->unsignedBigInteger('contact_id');
            $table->unsignedBigInteger('location_id');
            $table->char('acquisition_type', 1); // Adopted, Born, Purchased, Rescued, Transit, Other
            $table->text('description')->nullable();
            $table->text('story')->nullable();
            $table->text('health_notes')->nullable();
            $table->text('personality_notes')->nullable();
            $table->text('additional_notes')->nullable();
            $table->string('microchip_id')->unique()->nullable();
            $table->string('microchip_provider')->nullable();
            $table->datetime('microchip_registered_at')->nullable();
            $table->string('petable_type')->nullable();
            $table->unsignedBigInteger('petable_id')->nullable();
            $table->datetime('paid_at')->nullable();
            $table->unsignedTinyInteger('privacy_level')->default(2);
            $table->text('internal_notes')->nullable();
            $table->unsignedTinyInteger('version');
            $table->unsignedBigInteger('background_id')->nullable();
            $table->datetime('expires_at')->nullable();
            $table->char('status', 1);

            $table->foreign('background_id')->references('id')->on('backgrounds');
            $table->foreign('contact_id')->references('id')->on('contacts');
            $table->foreign('location_id')->references('id')->on('locations');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pet_credentials');
    }
};
