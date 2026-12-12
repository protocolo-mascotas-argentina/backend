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
        Schema::create('seen_pets', function (Blueprint $table) {
            $table->id();
            $table->string('token', 32)->unique();
            $table->char('species')->index();
            $table->char('gender')->index();
            $table->string('pet_name')->nullable();
            $table->dateTime('seen_at');
            $table->dateTime('reported_at');
            $table->unsignedBigInteger('contact_id');
            $table->unsignedBigInteger('location_id');
            $table->text('additional_notes')->nullable();

            $table->string('petable_type');
            $table->unsignedBigInteger('petable_id');
            $table->char('status', 1)->index()->default('A');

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
        Schema::dropIfExists('seen_pets');
    }
};
