<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_group_searches', function (Blueprint $table) {
            $table->id();
            $table->string('state');
            $table->string('city')->nullable();
            $table->string('neighborhood')->nullable();
            $table->char('species', 1)->nullable();
            $table->string('instructions', 500)->nullable();

            $table->unsignedBigInteger('pet_id')->nullable();
            $table->char('status', 1)->index()->default('Q');
            $table->unsignedInteger('candidates_found')->default(0);
            $table->text('error')->nullable();

            $table->unsignedBigInteger('triggered_by')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();

            $table->timestamps();

            $table->foreign('pet_id')->references('id')->on('pets')->nullOnDelete();
            $table->foreign('triggered_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_group_searches');
    }
};
