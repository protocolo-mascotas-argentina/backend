<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('web_search_runs', function (Blueprint $table): void {
            $table->id();
            $table->morphs('post');
            $table->foreignId('pet_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->default('running');
            $table->string('source')->default('scheduled');
            $table->unsignedSmallInteger('candidates_found')->default(0);
            $table->text('error')->nullable();
            $table->foreignId('triggered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('web_search_runs');
    }
};
