<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Found cases partner platforms push to us through MEIDAM-AR Intercambio
 * (cases:write). One row per partner case, keyed by its origin id so pushing
 * again updates it; every document received is kept alongside, so a case can
 * be reprocessed from what the partner actually sent.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exchange_inbound_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exchange_partner_id')->constrained()->cascadeOnDelete();
            $table->string('origin_id');
            $table->string('origin_url', 2048);
            $table->string('status', 16)->index();
            $table->text('reason')->nullable();
            $table->json('document');
            $table->char('photos_fingerprint', 64)->nullable();
            $table->string('event_id')->nullable();
            $table->foreignId('found_pet_id')->nullable()->constrained('found_pets')->nullOnDelete();
            $table->foreignId('duplicate_of_id')->nullable()->constrained('found_pets')->nullOnDelete();
            $table->unsignedInteger('pushes')->default(1);
            $table->timestamp('last_pushed_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('hidden_at')->nullable();
            $table->char('hidden_from_status', 1)->nullable();
            $table->timestamps();

            $table->unique(['exchange_partner_id', 'origin_id']);
        });

        Schema::create('exchange_inbound_payloads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exchange_inbound_case_id')->constrained()->cascadeOnDelete();
            $table->json('document');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_inbound_payloads');
        Schema::dropIfExists('exchange_inbound_cases');
    }
};
