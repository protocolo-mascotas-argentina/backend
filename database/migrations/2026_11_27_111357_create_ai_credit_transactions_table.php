<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_credit_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('wallet_id')->constrained('ai_credit_wallets')->cascadeOnDelete();
            $table->string('type', 20);
            $table->integer('amount');
            $table->integer('remaining')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->string('action', 40)->nullable();
            $table->foreignId('reservation_id')->nullable()->constrained('ai_credit_transactions')->nullOnDelete();
            $table->json('allocations')->nullable();
            $table->nullableMorphs('subject');
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['wallet_id', 'type']);
            $table->index(['type', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_credit_transactions');
    }
};
