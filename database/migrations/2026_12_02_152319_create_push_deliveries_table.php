<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per push we decided to send (or capped): it feeds the hourly cap,
     * the admin counters and the tap that marks the bell item read.
     */
    public function up(): void
    {
        Schema::create('push_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('notification_id')->nullable();
            $table->string('type', 40);
            $table->string('tag', 80);
            $table->string('url', 2048)->nullable();
            $table->string('status', 16);
            $table->unsignedSmallInteger('devices_sent')->default(0);
            $table->unsignedSmallInteger('devices_failed')->default(0);
            $table->unsignedSmallInteger('devices_expired')->default(0);
            $table->timestamp('clicked_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_deliveries');
    }
};
