<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('local_network_missions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('local_network_id')->constrained('local_networks')->cascadeOnDelete();
            $table->foreignId('pet_id')->nullable()->constrained('pets')->nullOnDelete();
            $table->string('template', 40)->default('custom');
            $table->string('title');
            $table->text('body')->nullable();
            $table->string('status', 10)->default('open')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['local_network_id', 'pet_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('local_network_missions');
    }
};
