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
        Schema::create('matching_showcases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lost_pet_id')->constrained('lost_pets')->cascadeOnDelete();
            $table->json('snapshot')->nullable();
            $table->json('warnings')->nullable();
            $table->json('media_ids')->nullable();
            $table->json('post_refs')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('owner_consulted')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamp('stale_at')->nullable();
            $table->string('stale_reason')->nullable();
            $table->timestamp('build_requested_at')->nullable();
            $table->timestamp('built_at')->nullable();
            $table->text('build_error')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique('lost_pet_id');
            $table->index(['published_at', 'position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('matching_showcases');
    }
};
