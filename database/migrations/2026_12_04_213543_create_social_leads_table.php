<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "Vale la pena revisar": a social network post someone suspects is about
     * a lost or found case, shown only to that case's family and staff. The
     * same post can be attached to several cases; each person who attaches
     * it leaves a report with their certainty and the search that found it.
     */
    public function up(): void
    {
        Schema::create('social_leads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pet_id')->constrained()->cascadeOnDelete();
            $table->string('url', 1024);
            $table->char('url_hash', 64);
            $table->string('platform', 20);
            $table->string('certainty', 20);
            $table->json('found_by');
            $table->decimal('photo_score', 5, 4)->nullable();
            $table->unsignedInteger('reports_count')->default(1);
            $table->foreignId('first_reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('family_verdict', 20)->nullable();
            $table->foreignId('verdict_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verdict_at')->nullable();
            $table->timestamp('hidden_at')->nullable();
            $table->foreignId('hidden_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['pet_id', 'url_hash']);
            $table->index('url_hash');
        });

        Schema::create('social_lead_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('social_lead_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('certainty', 20);
            $table->json('found_by');
            $table->decimal('photo_score', 5, 4)->nullable();
            $table->foreignId('quick_search_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('photo_lookup_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['social_lead_id', 'user_id']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_lead_reports');
        Schema::dropIfExists('social_leads');
    }
};
