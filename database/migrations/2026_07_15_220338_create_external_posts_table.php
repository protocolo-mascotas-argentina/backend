<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('external_posts', function (Blueprint $table) {
            $table->id();
            $table->string('source', 20)->default('INSTAGRAM')->index();

            $table->string('external_id')->unique();
            $table->string('original_url')->nullable();
            $table->string('handle')->nullable();
            $table->foreignId('instagram_account_id')->nullable()->constrained('instagram_accounts')->nullOnDelete();
            $table->string('apify_run_id')->nullable()->index();

            $table->json('raw')->nullable();

            $table->string('event_id')->nullable()->index();
            $table->foreignId('pet_id')->nullable()->constrained('pets')->nullOnDelete();
            $table->nullableMorphs('postable');

            $table->string('detected_type', 2)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->text('error')->nullable();
            $table->timestamp('imported_at')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('external_posts');
    }
};
