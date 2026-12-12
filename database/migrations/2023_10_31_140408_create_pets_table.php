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
        Schema::create('pets', function (Blueprint $table) {
            $table->id();
            $table->char('species', 1);
            $table->string('name')->nullable();
            $table->boolean('name_response');
            $table->string('colors');
            $table->longText('description');
            $table->date('date_of_birth');
            $table->boolean('is_exact_dob');
            $table->string('breed')->nullable();
            $table->char('gender', 1);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pets');
    }
};
