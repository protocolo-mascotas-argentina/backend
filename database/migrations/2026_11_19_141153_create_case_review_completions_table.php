<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('case_review_completions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lost_pet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('case_review_run_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_owner')->default(false);
            $table->boolean('is_staff')->default(false);
            $table->unsignedInteger('cases_count');
            $table->unsignedInteger('seconds_watched')->default(0);
            $table->timestamp('completed_at');
            $table->timestamps();

            $table->unique(['case_review_run_id', 'user_id']);
            $table->index(['lost_pet_id', 'completed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('case_review_completions');
    }
};
