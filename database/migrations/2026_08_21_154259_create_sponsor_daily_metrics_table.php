<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sponsor_daily_metrics', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->foreignId('sponsor_id')->constrained('sponsors')->cascadeOnDelete();
            $table->foreignId('contract_id')->constrained('sponsor_contracts')->cascadeOnDelete();
            $table->foreignId('zone_id')->constrained('zones')->cascadeOnDelete();
            $table->string('placement_code', 50);
            $table->unsignedBigInteger('impressions')->default(0);
            $table->unsignedBigInteger('clicks')->default(0);
            $table->timestamps();

            $table->unique(['date', 'sponsor_id', 'contract_id', 'zone_id', 'placement_code'], 'sponsor_daily_metrics_unique');
            $table->index(['date', 'sponsor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sponsor_daily_metrics');
    }
};
