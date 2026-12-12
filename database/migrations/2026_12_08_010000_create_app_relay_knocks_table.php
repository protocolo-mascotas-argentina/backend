<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_relay_knocks', function (Blueprint $table) {
            $table->id();
            $table->string('knock_key', 80)->unique();
            $table->char('case_id', 26);
            $table->char('recipient_key', 43)->nullable();
            $table->char('sender_key', 43)->index();
            $table->unsignedBigInteger('sent_at_ms');
            $table->binary('tuple');
            $table->binary('signature');
            $table->timestamp('expires_at')->index();
            $table->timestamp('created_at')->nullable();

            $table->index(['case_id', 'id']);
            $table->index(['recipient_key', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_relay_knocks');
    }
};
