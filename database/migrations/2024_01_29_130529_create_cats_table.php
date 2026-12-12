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
        Schema::create('cats', function (Blueprint $table) {
            $table->id();
            $table->string('breed')->nullable();
            $table->char('gender')->nullable();
            $table->string('eyes')->nullable();
            $table->string('colors')->nullable();
            $table->integer('size')->nullable();
            $table->date('dob')->nullable();
            $table->boolean('tag')->nullable();
            $table->boolean('collar')->nullable();
            $table->longText('other')->nullable();
            $table->longText('health')->nullable();
            $table->unsignedInteger('profile_quality')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cats');
    }
};
