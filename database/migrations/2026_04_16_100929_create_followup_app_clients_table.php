<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('followup_app_clients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('client_id', 64)->unique();
            $table->boolean('is_installed')->default(false);
            $table->timestamp('installed_at')->nullable();
            $table->boolean('is_subscribed')->default(false);
            $table->timestamp('subscribed_at')->nullable();
            $table->unsignedTinyInteger('followed_count')->default(0);
            $table->boolean('notifications_enabled')->default(false);
            $table->string('platform', 40)->nullable();
            $table->string('app_version', 40)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->string('last_ip', 45)->nullable();
            $table->string('last_user_agent')->nullable();
            $table->timestamps();

            $table->index('last_seen_at');
            $table->index(['is_installed', 'last_seen_at']);
            $table->index(['is_subscribed', 'last_seen_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('followup_app_clients');
    }
};
