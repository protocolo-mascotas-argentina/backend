<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Platforms that exchange cases with us through MEIDAM-AR Intercambio. Their
 * keys are Sanctum tokens whose tokenable is the partner, not a person.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exchange_partners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('publisher')->unique();
            $table->string('contact_email');
            $table->text('purpose');
            $table->string('status', 16)->default('pending')->index();
            $table->json('abilities')->nullable();
            $table->timestamp('terms_accepted_at');
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paused_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_partners');
    }
};
