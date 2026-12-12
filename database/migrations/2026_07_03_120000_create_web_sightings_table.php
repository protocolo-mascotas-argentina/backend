<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('web_sightings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pet_id')->constrained()->cascadeOnDelete();
            $table->string('url', 1024);
            $table->char('url_hash', 64);
            $table->string('title')->nullable();
            $table->text('snippet')->nullable();
            $table->string('source')->nullable();
            $table->unsignedTinyInteger('confidence')->default(0);
            $table->json('matched')->nullable();
            $table->string('status')->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['pet_id', 'url_hash']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('web_sightings');
    }
};
