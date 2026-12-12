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
        Schema::create('reunited_pets', function (Blueprint $table) {
            $table->id();
            $table->string('token', 32)->unique();
            $table->char('species')->index();
            $table->char('gender')->index();
            $table->string('pet_name')->nullable();
            $table->dateTime('reunited_at');
            $table->dateTime('reported_at');
            $table->longText('story')->nullable();
            $table->text('links')->nullable();

            $table->bigInteger('lost_id')->unsigned()->nullable();
            $table->bigInteger('found_id')->unsigned()->nullable();

            $table->foreign('lost_id')->references('id')->on('lost_pets')->onDelete('cascade');
            $table->foreign('found_id')->references('id')->on('found_pets')->onDelete('cascade');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reunited_pets');
    }
};
