<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The paid phone lookup is gone: the reports it read are internal fraud intel
 * now, not a product. `phone_lookup_searches` went with it — a log of who asked
 * about whose number is the most sensitive row in the feature, and it serves
 * nothing once nobody can search.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('phone_lookup_searches');
        Schema::dropIfExists('phone_lookup_purchases');
    }

    public function down(): void
    {
        Schema::create('phone_lookup_purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('phone_searched', 50);
            $table->decimal('price', 10, 2)->default(3500);
            $table->string('payment_url')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->string('signature')->nullable();
            $table->timestamps();
        });

        Schema::create('phone_lookup_searches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('phone_raw', 50);
            $table->string('phone_normalized', 20)->index();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();
        });
    }
};
