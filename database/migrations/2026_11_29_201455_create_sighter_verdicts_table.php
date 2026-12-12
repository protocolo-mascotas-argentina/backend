<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sighter_verdicts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pet_sightseeing_id')->constrained('pet_sightseeings')->cascadeOnDelete();
            $table->foreignId('quick_sightseeing_id')->constrained('quick_sightseeings')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('answer', 10);
            $table->boolean('shares_contact')->default(false);
            $table->string('still_there', 10)->nullable();
            $table->boolean('can_hold')->nullable();
            $table->timestamp('alerted_at')->nullable();
            $table->timestamp('capped_at')->nullable();
            $table->timestamps();

            $table->unique(['pet_sightseeing_id', 'user_id']);
            $table->index(['user_id', 'answer', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sighter_verdicts');
    }
};
