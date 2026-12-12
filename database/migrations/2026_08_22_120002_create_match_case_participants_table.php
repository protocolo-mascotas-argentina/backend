<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('match_case_participants', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('match_case_id');
            $table->string('role', 8);

            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('contact_id')->nullable();
            $table->string('email')->nullable();
            $table->string('name')->nullable();

            $table->string('token', 64)->unique();
            $table->dateTime('token_revoked_at')->nullable();

            $table->string('decision', 16)->default('none');
            $table->string('decision_reason', 32)->nullable();
            $table->text('decision_note')->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->unsignedBigInteger('acted_by_user_id')->nullable();

            $table->dateTime('notified_at')->nullable();
            $table->dateTime('last_seen_at')->nullable();

            $table->timestamps();

            $table->unique(['match_case_id', 'role']);
            $table->index(['user_id', 'decision']);

            $table->foreign('match_case_id')->references('id')->on('match_cases')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('contact_id')->references('id')->on('contacts')->nullOnDelete();
            $table->foreign('acted_by_user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_case_participants');
    }
};
