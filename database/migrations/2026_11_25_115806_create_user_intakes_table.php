<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_intakes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('intents')->nullable();
            $table->string('intent_other', 200)->nullable();
            $table->string('identity', 30)->nullable()->index();
            $table->string('identity_other', 200)->nullable();
            $table->string('business_name', 150)->nullable();
            $table->string('business_locality', 150)->nullable();
            $table->string('business_contact', 150)->nullable();
            $table->timestamp('answered_at')->nullable()->index();
            $table->timestamp('snoozed_until')->nullable();
            $table->unsignedTinyInteger('snooze_count')->default(0);
            $table->timestamp('followup_sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_intakes');
    }
};
