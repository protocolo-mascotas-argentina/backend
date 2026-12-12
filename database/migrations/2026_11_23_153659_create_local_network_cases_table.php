<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('local_network_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('local_network_id')->constrained('local_networks')->cascadeOnDelete();
            $table->foreignId('pet_id')->constrained('pets')->cascadeOnDelete();
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['local_network_id', 'pet_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('local_network_cases');
    }
};
