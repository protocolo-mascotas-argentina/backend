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
        Schema::create('pet_photo_embeddings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('media_id');
            $table->unsignedBigInteger('pet_id')->index();
            $table->string('view', 20)->nullable();
            $table->unsignedTinyInteger('view_confidence')->nullable();
            $table->boolean('pet_visible')->default(true);
            $table->string('model', 80);
            $table->unsignedSmallInteger('dimensions')->nullable();
            $table->binary('vector')->nullable();
            $table->unsignedInteger('tokens')->default(0);
            $table->timestamps();

            $table->unique(['media_id', 'model']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pet_photo_embeddings');
    }
};
