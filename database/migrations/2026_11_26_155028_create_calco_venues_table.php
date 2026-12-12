<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calco_venues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('registrant', 20);
            $table->string('name', 160);
            $table->string('type', 30);
            $table->string('address', 200);
            $table->string('city', 120);
            $table->string('province', 60);
            $table->string('social', 160)->nullable();
            $table->string('calco_reference', 60)->nullable();
            $table->string('dedupe_key', 300)->index();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->string('formatted_address')->nullable();
            $table->timestamp('owner_consent_at');
            $table->timestamp('thanked_at')->nullable();
            $table->foreignId('thanked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('hidden_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['province', 'city']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calco_venues');
    }
};
