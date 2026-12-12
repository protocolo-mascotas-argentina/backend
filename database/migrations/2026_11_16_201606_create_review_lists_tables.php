<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Listas de revisión: a curated set of lost↔found and lost↔seen pairs that the
 * team sends to the families involved so they can tell us, pair by pair,
 * whether it is their pet. Named "review_list" because "list" collides with
 * PHP's list() and the List.js global already used on the frontend.
 *
 * Every row is disposable: a list expires and is purged with everything that
 * hangs off it. Votes synced to the pairs survive the purge.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('review_lists', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('title');
            $table->text('public_note')->nullable();
            $table->text('internal_note')->nullable();

            $table->unsignedBigInteger('focus_pet_id')->nullable();
            $table->unsignedBigInteger('created_by_user_id')->nullable();

            $table->boolean('guest_view_enabled')->default(false);
            $table->dateTime('sent_at')->nullable();
            $table->dateTime('expires_at')->index();

            $table->timestamps();

            $table->foreign('focus_pet_id')->references('id')->on('pets')->nullOnDelete();
            $table->foreign('created_by_user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('review_list_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('review_list_id');
            $table->morphs('pairable');
            $table->unsignedInteger('position')->default(0);
            $table->text('note')->nullable();
            $table->unsignedBigInteger('added_by_user_id')->nullable();

            $table->unsignedTinyInteger('snapshot_match')->nullable();
            $table->decimal('snapshot_distance', 8, 2)->nullable();
            $table->integer('snapshot_days')->nullable();

            $table->timestamps();

            $table->unique(['review_list_id', 'pairable_type', 'pairable_id'], 'review_list_entries_pair_unique');

            $table->foreign('review_list_id')->references('id')->on('review_lists')->cascadeOnDelete();
            $table->foreign('added_by_user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('review_list_recipients', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('review_list_id');
            $table->morphs('post');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('contact_id')->nullable();
            $table->string('email')->nullable();
            $table->string('name')->nullable();

            $table->unsignedInteger('sends_count')->default(0);
            $table->dateTime('last_sent_at')->nullable();
            $table->dateTime('link_requested_at')->nullable();
            $table->dateTime('last_seen_at')->nullable();

            $table->timestamps();

            $table->unique(['review_list_id', 'post_type', 'post_id'], 'review_list_recipients_post_unique');

            $table->foreign('review_list_id')->references('id')->on('review_lists')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('contact_id')->references('id')->on('contacts')->nullOnDelete();
        });

        Schema::create('review_list_responses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('review_list_entry_id');
            $table->unsignedBigInteger('review_list_recipient_id');

            $table->string('decision', 16)->nullable();
            $table->string('reason', 32)->nullable();
            $table->text('note')->nullable();
            $table->dateTime('decided_at')->nullable();

            $table->dateTime('contacts_seen_at')->nullable();

            $table->timestamps();

            $table->unique(['review_list_entry_id', 'review_list_recipient_id'], 'review_list_responses_unique');

            $table->foreign('review_list_entry_id')->references('id')->on('review_list_entries')->cascadeOnDelete();
            $table->foreign('review_list_recipient_id')->references('id')->on('review_list_recipients')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_list_responses');
        Schema::dropIfExists('review_list_recipients');
        Schema::dropIfExists('review_list_entries');
        Schema::dropIfExists('review_lists');
    }
};
