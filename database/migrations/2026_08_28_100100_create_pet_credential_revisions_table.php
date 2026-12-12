<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every reissue keeps the version it replaced, so a card in the wild can
     * always be traced back to the data it was printed with.
     */
    public function up(): void
    {
        Schema::create('pet_credential_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pet_credential_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('version');
            $table->json('snapshot');
            $table->string('reason')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('fee_waived')->default(false);
            $table->timestamps();

            $table->index(['pet_credential_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pet_credential_revisions');
    }
};
