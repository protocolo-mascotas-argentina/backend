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
        Schema::create('quick_searches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('query', 500);
            $table->string('query_hash', 64)->index();
            $table->json('parsed')->nullable();
            $table->boolean('charged')->default(false);
            $table->boolean('fallback')->default(false);
            $table->decimal('center_lat', 6, 2)->nullable();
            $table->decimal('center_lng', 6, 2)->nullable();
            $table->string('place_label', 120)->nullable();
            $table->decimal('radius_km', 6, 1)->nullable();
            $table->binary('query_vector')->nullable();
            $table->string('image_path')->nullable();
            $table->json('image_attributes')->nullable();
            $table->binary('image_vector')->nullable();
            $table->timestamp('image_purged_at')->nullable();
            $table->json('results')->nullable();
            $table->unsignedSmallInteger('results_count')->default(0);
            $table->json('feedback')->nullable();
            $table->unsignedInteger('latency_ms')->nullable();
            $table->string('error', 1000)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quick_searches');
    }
};
