<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sponsor_contract_placements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained('sponsor_contracts')->cascadeOnDelete();
            $table->string('placement_code', 50);
            $table->timestamps();

            $table->unique(['contract_id', 'placement_code']);
            $table->index('placement_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sponsor_contract_placements');
    }
};
