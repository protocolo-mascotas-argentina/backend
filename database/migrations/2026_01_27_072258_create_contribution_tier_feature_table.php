<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('contrib_tier_feature', function (Blueprint $table) {
            $table->foreignId('contribution_tier_id')->constrained()->cascadeOnDelete();
            $table->foreignId('contribution_feature_id')->constrained()->cascadeOnDelete();

            $table->primary(['contribution_tier_id', 'contribution_feature_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contrib_tier_feature');
    }
};
