<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('local_network_mission_checkins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('local_network_mission_id')->constrained('local_network_missions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('note', 500)->nullable();
            $table->timestamps();

            $table->unique(['local_network_mission_id', 'user_id'], 'ln_mission_checkins_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('local_network_mission_checkins');
    }
};
