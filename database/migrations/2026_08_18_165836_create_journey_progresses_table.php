<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journey_progresses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pet_id')->unique();
            $table->char('token', 48)->unique();
            $table->string('persona', 20)->index();
            $table->char('species', 1)->default('A');
            $table->timestamp('anchor_at')->nullable();
            $table->timestamp('last_emailed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('pet_id')->references('id')->on('pets')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journey_progresses');
    }
};
