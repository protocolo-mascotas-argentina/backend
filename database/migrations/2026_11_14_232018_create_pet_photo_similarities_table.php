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
        Schema::create('pet_photo_similarities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('lost_pet_id');
            $table->string('counterpart_type');
            $table->unsignedBigInteger('counterpart_id');
            $table->string('model', 80);
            $table->decimal('score', 5, 4);
            $table->decimal('same_view_score', 5, 4)->nullable();
            $table->unsignedBigInteger('best_lost_media_id')->nullable();
            $table->unsignedBigInteger('best_counterpart_media_id')->nullable();
            $table->string('best_views', 45)->nullable();
            $table->unsignedSmallInteger('compared_pairs')->default(0);
            $table->unsignedSmallInteger('same_view_pairs')->default(0);
            $table->timestamps();

            $table->unique(['lost_pet_id', 'counterpart_type', 'counterpart_id', 'model'], 'pet_photo_similarities_pair_unique');
            $table->index(['counterpart_type', 'counterpart_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pet_photo_similarities');
    }
};
