<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Proof that a given user read a given revision of a set. Kept as its own row
 * per revision so the history survives a later rewrite of the instructions.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pet_instruction_acceptances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pet_instruction_set_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('revision');
            $table->timestamp('accepted_at');
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'pet_instruction_set_id', 'revision'], 'pet_instruction_acceptances_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pet_instruction_acceptances');
    }
};
