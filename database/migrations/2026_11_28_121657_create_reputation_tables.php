<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reputation_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('signal', 40);
            $table->smallInteger('weight')->nullable();
            $table->string('source_type')->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason', 500)->nullable();
            $table->timestamp('occurred_at');
            $table->timestamp('expires_at')->nullable();
            $table->boolean('permanent')->default(false);
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason', 500)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'signal']);
            $table->index(['source_type', 'source_id']);
        });

        Schema::create('reputation_pins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('level', 16);
            $table->string('reason', 500);
            $table->foreignId('pinned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('reputation_level', 16)->default('neutral')->after('ai_consent_version')->index();
            $table->timestamp('reputation_level_at')->nullable()->after('reputation_level');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['reputation_level']);
            $table->dropColumn(['reputation_level', 'reputation_level_at']);
        });

        Schema::dropIfExists('reputation_pins');
        Schema::dropIfExists('reputation_events');
    }
};
