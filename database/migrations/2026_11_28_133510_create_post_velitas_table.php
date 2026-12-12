<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_velitas', function (Blueprint $table) {
            $table->id();
            $table->morphs('post');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('lit_at');
            $table->timestamp('burns_out_at');
            $table->timestamp('dark_notified_at')->nullable();
            $table->timestamps();

            $table->index(['post_type', 'post_id', 'burns_out_at']);
            $table->index(['burns_out_at', 'dark_notified_at']);
            $table->index(['user_id', 'lit_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_velitas');
    }
};
