<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('web_search_hits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('web_search_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pet_id')->nullable()->constrained()->nullOnDelete();
            $table->string('query')->nullable();
            $table->string('title')->nullable();
            $table->string('url', 1024);
            $table->string('domain')->nullable();
            $table->string('platform')->nullable();
            $table->string('account')->nullable();
            $table->decimal('score', 6, 4)->default(0);
            $table->text('content')->nullable();
            $table->boolean('promoted')->default(false);
            $table->timestamps();

            $table->index('domain');
            $table->index('platform');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('web_search_hits');
    }
};
