<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sponsor_contract_zones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained('sponsor_contracts')->cascadeOnDelete();
            $table->foreignId('zone_id')->constrained('zones')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['contract_id', 'zone_id']);
            $table->index('zone_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sponsor_contract_zones');
    }
};
