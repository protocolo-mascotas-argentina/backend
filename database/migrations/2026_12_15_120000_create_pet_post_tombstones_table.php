<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pet_post_tombstones', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 10);
            $table->unsignedBigInteger('post_id');
            $table->unsignedBigInteger('pet_id')->nullable()->index();
            $table->string('species', 20)->nullable();
            $table->string('gender', 20)->nullable();
            $table->string('province')->nullable();
            $table->string('city')->nullable();
            $table->string('status', 30)->nullable();
            $table->string('source', 30)->nullable();
            $table->date('occurred_at')->nullable();
            $table->date('reported_at')->nullable();
            $table->timestamp('post_created_at')->nullable();
            $table->string('photo_path')->nullable();
            $table->unsignedBigInteger('quick_sightseeing_id')->nullable()->index();
            $table->string('app_author_key', 43)->nullable();
            $table->string('app_case_id', 100)->nullable();
            $table->timestamp('pruned_at');
            $table->timestamps();

            $table->unique(['kind', 'post_id']);
            $table->index(['app_author_key', 'app_case_id']);
            $table->index(['kind', 'province']);
            $table->index(['kind', 'post_created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pet_post_tombstones');
    }
};
