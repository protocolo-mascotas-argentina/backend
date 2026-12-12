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
        Schema::create('contribution_feature_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lost_pet_id')->constrained('lost_pets')->cascadeOnDelete();
            $table->string('feature_key', 50);
            $table->string('tier_slug', 50)->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('source', 30);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->json('context')->nullable();
            $table->json('result')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->unique(['lost_pet_id', 'feature_key']);
            $table->index(['status', 'feature_key']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contribution_feature_grants');
    }
};
