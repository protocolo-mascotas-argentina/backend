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
        Schema::create('pet_search_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pet_id')->unique();
            $table->string('kind', 10);
            $table->unsignedBigInteger('post_id');
            $table->char('species', 1)->nullable();
            $table->char('status', 1);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->dateTime('occurred_at')->nullable();
            $table->decimal('lat', 10, 8)->nullable();
            $table->decimal('lng', 11, 8)->nullable();
            $table->text('body');
            $table->string('body_hash', 64);
            $table->string('description_hash', 64)->nullable();
            $table->text('description_summary')->nullable();
            $table->json('marks')->nullable();
            $table->string('model', 80)->nullable();
            $table->unsignedSmallInteger('dimensions')->nullable();
            $table->binary('vector')->nullable();
            $table->string('embedded_hash', 64)->nullable();
            $table->timestamp('indexed_at')->nullable();
            $table->timestamps();

            $table->index(['species', 'kind', 'occurred_at']);
            $table->index(['lat', 'lng']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pet_search_documents');
    }
};
