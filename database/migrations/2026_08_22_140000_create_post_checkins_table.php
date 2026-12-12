<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_checkins', function (Blueprint $table) {
            $table->id();

            $table->string('post_type');
            $table->unsignedBigInteger('post_id');
            $table->unsignedBigInteger('pet_id')->nullable();

            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('email');
            $table->string('name')->nullable();

            $table->string('token', 64)->unique();
            $table->dateTime('expires_at')->nullable();

            $table->dateTime('sent_at')->nullable();
            $table->unsignedBigInteger('sent_by_user_id')->nullable();
            $table->dateTime('opened_at')->nullable();

            $table->string('answer', 16)->nullable();
            $table->text('note')->nullable();
            $table->dateTime('responded_at')->nullable();

            $table->timestamps();

            $table->index(['post_type', 'post_id']);
            $table->index(['pet_id', 'responded_at']);

            $table->foreign('pet_id')->references('id')->on('pets')->nullOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('sent_by_user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_checkins');
    }
};
