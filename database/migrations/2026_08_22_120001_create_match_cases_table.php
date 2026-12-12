<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('match_cases', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pet_comparison_id')->nullable()->unique();
            $table->unsignedBigInteger('lost_pet_id');
            $table->unsignedBigInteger('found_pet_id');

            $table->string('state', 32)->default('pending')->index();

            $table->unsignedTinyInteger('match_percent')->nullable();
            $table->unsignedInteger('score')->nullable();
            $table->unsignedInteger('distance')->nullable();

            $table->dateTime('whitelisted_at')->nullable();
            $table->unsignedBigInteger('whitelisted_by_user_id')->nullable();
            $table->string('whitelist_source', 16)->nullable();

            $table->dateTime('notified_at')->nullable();
            $table->dateTime('last_reminder_at')->nullable();
            $table->dateTime('awaiting_counterpart_since')->nullable();
            $table->dateTime('expires_at')->nullable();

            $table->dateTime('closed_at')->nullable();
            $table->string('close_reason', 32)->nullable();

            $table->string('whatsapp_group_url')->nullable();
            $table->unsignedBigInteger('whatsapp_group_set_by_user_id')->nullable();
            $table->dateTime('whatsapp_group_sent_at')->nullable();

            $table->unsignedBigInteger('reunited_pet_id')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['lost_pet_id', 'found_pet_id']);
            $table->index(['state', 'expires_at']);

            $table->foreign('pet_comparison_id')->references('id')->on('pet_comparisons')->nullOnDelete();
            $table->foreign('lost_pet_id')->references('id')->on('lost_pets')->cascadeOnDelete();
            $table->foreign('found_pet_id')->references('id')->on('found_pets')->cascadeOnDelete();
            $table->foreign('whitelisted_by_user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('whatsapp_group_set_by_user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('reunited_pet_id')->references('id')->on('reunited_pets')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_cases');
    }
};
