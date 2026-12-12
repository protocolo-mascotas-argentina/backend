<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Your case looks like ours": coincidences partner platforms propose through
 * MEIDAM-AR Intercambio, after one of their people reviewed them. Ours to
 * moderate; a partner proposing the same pair twice gets the same receipt.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exchange_match_proposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exchange_partner_id')->constrained()->cascadeOnDelete();
            $table->morphs('post');
            $table->string('origin_id');
            $table->string('candidate_publisher');
            $table->string('candidate_id');
            $table->string('candidate_url');
            $table->unsignedTinyInteger('score')->nullable();
            $table->text('note')->nullable();
            $table->string('status', 16)->default('received')->index();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['exchange_partner_id', 'origin_id', 'candidate_id'], 'exchange_match_proposals_pair_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_match_proposals');
    }
};
