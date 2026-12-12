<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_requests', function (Blueprint $table) {
            $table->id();
            $table->string('surface', 16);
            $table->string('method', 8);
            $table->string('route', 120)->nullable();
            $table->string('path', 255);
            $table->string('operation', 120)->nullable();
            $table->unsignedSmallInteger('status');
            $table->unsignedInteger('duration_ms');
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->foreignId('exchange_partner_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->json('query')->nullable();
            $table->json('headers')->nullable();
            $table->json('body')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('created_at');
            $table->index(['surface', 'created_at']);
            $table->index(['status', 'created_at']);
            $table->index(['route', 'created_at']);
            $table->index(['ip', 'created_at']);
            $table->index(['exchange_partner_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_requests');
    }
};
