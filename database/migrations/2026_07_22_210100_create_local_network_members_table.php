<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('local_network_members', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('local_network_id');
            $table->unsignedBigInteger('user_id');
            $table->string('role')->default('member');
            $table->string('status')->default('active');
            $table->dateTime('joined_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('local_network_id')->references('id')->on('local_networks')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->unique(['local_network_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('local_network_members');
    }
};
