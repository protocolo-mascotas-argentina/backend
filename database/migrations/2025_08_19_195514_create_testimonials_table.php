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
        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('person_name');
            $table->string('pet_name');
            $table->string('case_number');
            $table->unsignedTinyInteger('rating');
            $table->text('public_message');
            $table->text('private_message')->nullable();
            $table->boolean('consent')->default(false);
            $table->boolean('approved')->default(false);
            $table->unsignedTinyInteger('priority')->default(5);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('testimonials');
    }
};
