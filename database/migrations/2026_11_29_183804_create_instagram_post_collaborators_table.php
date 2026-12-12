<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('instagram_post_collaborators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instagram_post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('gathering_id')->constrained()->cascadeOnDelete();
            $table->string('username', 30);
            $table->string('reason', 20);
            $table->decimal('distance_km', 6, 1)->nullable();
            $table->string('status', 20)->index();
            $table->timestamp('invited_at')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamp('final_at')->nullable();
            $table->string('error', 1000)->nullable();
            $table->timestamps();

            $table->unique(['instagram_post_id', 'gathering_id'], 'ig_post_collaborators_post_gathering_unique');
            $table->index(['gathering_id', 'created_at'], 'ig_post_collaborators_gathering_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('instagram_post_collaborators');
    }
};
