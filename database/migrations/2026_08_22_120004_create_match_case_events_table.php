<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('match_case_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('match_case_id');
            $table->string('type', 32)->index();
            $table->unsignedBigInteger('actor_user_id')->nullable();
            $table->unsignedBigInteger('participant_id')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['match_case_id', 'created_at']);

            $table->foreign('match_case_id')->references('id')->on('match_cases')->cascadeOnDelete();
            $table->foreign('actor_user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('participant_id')->references('id')->on('match_case_participants')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_case_events');
    }
};
