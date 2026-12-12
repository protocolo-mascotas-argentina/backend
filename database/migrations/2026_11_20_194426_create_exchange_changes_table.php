<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The MEIDAM-AR Intercambio changes feed: the latest event of every case we
 * ever shared, in the order it happened. A new event replaces the case's
 * previous row, so the id is both the feed order and the partners' cursor.
 *
 * The filter columns copy the case at the time of the event, so listing and
 * filtering cases never joins three post tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exchange_changes', function (Blueprint $table) {
            $table->id();
            $table->morphs('post');
            $table->string('event', 8);
            $table->string('origin_id');
            $table->string('origin_url');
            $table->string('kind', 8);
            $table->char('species', 1)->nullable();
            $table->string('state', 60)->nullable();
            $table->decimal('lat', 10, 8)->nullable();
            $table->decimal('lng', 11, 8)->nullable();
            $table->timestamp('occurred_at')->index();

            $table->unique(['post_type', 'post_id']);
            $table->index('origin_id');
            $table->index(['event', 'kind', 'species']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_changes');
    }
};
