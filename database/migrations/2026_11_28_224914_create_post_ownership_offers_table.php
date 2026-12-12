<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_ownership_offers', function (Blueprint $table) {
            $table->id();
            $table->morphs('post');
            $table->string('origin', 20);
            $table->foreignId('from_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('to_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('offered_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reason');
            $table->boolean('keep_previous_holder')->default(true);
            $table->boolean('use_recipient_contact')->default(false);
            $table->boolean('ignore_lost_post_limit')->default(false);
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('declined_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['to_user_id', 'accepted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_ownership_offers');
    }
};
