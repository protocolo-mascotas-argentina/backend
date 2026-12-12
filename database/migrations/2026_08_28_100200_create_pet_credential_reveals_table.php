<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Who asked to see the family behind an IDM, and what a finder left when
     * the card is set to "apagada" and shows no data at all.
     */
    public function up(): void
    {
        Schema::create('pet_credential_reveals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pet_credential_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 16);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('finder_name')->nullable();
            $table->string('finder_phone')->nullable();
            $table->text('message')->nullable();
            $table->timestamps();

            $table->index(['pet_credential_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pet_credential_reveals');
    }
};
