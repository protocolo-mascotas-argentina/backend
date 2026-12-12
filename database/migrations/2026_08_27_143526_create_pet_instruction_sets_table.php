<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One set per post type and species: the block of instructions a family has to
 * read and accept before the posting form opens. `revision` is what makes an
 * acceptance stale — bump it and everyone reads the set again.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pet_instruction_sets', function (Blueprint $table) {
            $table->id();
            $table->string('post_type', 16);
            $table->string('species', 4);
            $table->string('headline');
            $table->string('subheadline')->nullable();
            $table->string('acceptance_label');
            $table->unsignedInteger('revision')->default(1);
            $table->boolean('enabled')->default(true);
            $table->timestamps();

            $table->unique(['post_type', 'species']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pet_instruction_sets');
    }
};
