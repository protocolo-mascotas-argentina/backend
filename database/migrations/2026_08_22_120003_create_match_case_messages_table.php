<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('match_case_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('match_case_id');
            $table->text('body');
            $table->unsignedBigInteger('participant_id')->nullable();
            $table->unsignedBigInteger('posted_by_user_id')->nullable();
            $table->unsignedBigInteger('on_behalf_of_participant_id')->nullable();
            $table->timestamps();

            $table->index(['match_case_id', 'created_at']);

            $table->foreign('match_case_id')->references('id')->on('match_cases')->cascadeOnDelete();
            $table->foreign('participant_id')->references('id')->on('match_case_participants')->nullOnDelete();
            $table->foreign('posted_by_user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('on_behalf_of_participant_id')->references('id')->on('match_case_participants')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_case_messages');
    }
};
