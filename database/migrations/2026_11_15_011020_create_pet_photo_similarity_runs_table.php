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
        Schema::create('pet_photo_similarity_runs', function (Blueprint $table) {
            $table->id();
            $table->string('post_type');
            $table->unsignedBigInteger('post_id');
            $table->unsignedBigInteger('pet_id')->nullable()->index();
            $table->string('source', 20);
            $table->unsignedBigInteger('triggered_by_user_id')->nullable();
            $table->string('status', 20);
            $table->unsignedSmallInteger('pairs_total')->default(0);
            $table->unsignedSmallInteger('pairs_scored')->default(0);
            $table->unsignedSmallInteger('photos_embedded')->default(0);
            $table->text('error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['post_type', 'post_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pet_photo_similarity_runs');
    }
};
