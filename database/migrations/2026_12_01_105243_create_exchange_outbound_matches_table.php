<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Coincidences we told a partner about (POST /matches on their side): one of
 * our lost cases against a found case they pushed to us, sent only after a
 * moderator verified the pair. One row per pair, so it is never sent twice.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exchange_outbound_matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exchange_partner_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exchange_inbound_case_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pet_comparison_id')->constrained()->cascadeOnDelete();
            $table->string('status', 16)->index();
            $table->string('receipt')->nullable();
            $table->unsignedSmallInteger('response_status')->nullable();
            $table->text('error')->nullable();
            $table->text('note')->nullable();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique(['exchange_inbound_case_id', 'pet_comparison_id'], 'exchange_outbound_matches_pair_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_outbound_matches');
    }
};
