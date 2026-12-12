<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pet_instruction_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pet_instruction_set_id')->constrained()->cascadeOnDelete();
            $table->string('icon', 16)->nullable();
            $table->string('title');
            $table->text('body');
            $table->unsignedInteger('position')->default(1);
            $table->boolean('enabled')->default(true);
            $table->timestamps();

            $table->index(['pet_instruction_set_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pet_instruction_items');
    }
};
