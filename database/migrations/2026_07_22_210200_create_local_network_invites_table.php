<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('local_network_invites', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('local_network_id');
            $table->string('token', 64)->unique();
            $table->string('email');
            $table->string('name')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('source_lost_pet_id')->nullable();
            $table->string('status')->default('pending')->index();
            $table->unsignedBigInteger('invited_by');
            $table->dateTime('sent_at')->nullable();
            $table->dateTime('accepted_at')->nullable();
            $table->dateTime('expires_at')->nullable();

            $table->timestamps();

            $table->foreign('local_network_id')->references('id')->on('local_networks')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('invited_by')->references('id')->on('users');
            $table->index(['local_network_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('local_network_invites');
    }
};
