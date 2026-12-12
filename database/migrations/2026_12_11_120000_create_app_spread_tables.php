<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phone-to-phone spread (mm-mobile docs/spread.md, phase B): carry receipts
 * two phones co-signed when a case with a post here passed between them, the
 * meeting receipts that let a receiver count, and the last wall bump the
 * network gave each post. A counted carry receipt is a network velita.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_carry_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('case_id', 40);
            $table->unsignedBigInteger('pet_id');
            $table->nullableMorphs('post');
            $table->string('giver_key', 43);
            $table->string('receiver_key', 43);
            $table->string('week', 8);
            $table->binary('tuple');
            $table->binary('giver_signature');
            $table->binary('receiver_signature');
            $table->timestamp('lit_at')->nullable();
            $table->timestamp('burns_out_at')->nullable();
            $table->timestamps();

            $table->unique(['pet_id', 'receiver_key']);
            $table->index(['receiver_key', 'lit_at']);
            $table->index(['post_type', 'post_id', 'lit_at']);
            $table->index(['post_type', 'post_id', 'burns_out_at']);
        });

        Schema::create('app_meeting_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('signer_key', 43);
            $table->string('subject_key', 43);
            $table->string('week', 8);
            $table->binary('tuple');
            $table->binary('signature');
            $table->timestamps();

            $table->unique(['signer_key', 'subject_key']);
            $table->index('subject_key');
        });

        Schema::create('post_network_bumps', function (Blueprint $table) {
            $table->id();
            $table->morphs('post');
            $table->timestamp('bumped_at');
            $table->timestamps();

            $table->unique(['post_type', 'post_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_network_bumps');
        Schema::dropIfExists('app_meeting_receipts');
        Schema::dropIfExists('app_carry_receipts');
    }
};
