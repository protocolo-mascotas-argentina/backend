<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('web_search_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('web_search_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pet_id')->nullable()->constrained()->nullOnDelete();
            $table->string('query')->nullable();
            $table->string('image_url', 2048);
            $table->text('description')->nullable();
            $table->string('source_url', 1024)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('web_search_images');
    }
};
