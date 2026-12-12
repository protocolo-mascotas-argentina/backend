<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Traits a document needs to identify one animal, as opposed to the bands
     * and flags the matching algorithm uses to compare two.
     *
     * `tail_length` is deliberately untouched: the search filters and the
     * comparison table read it as a yes/no and keep working as they are.
     */
    public function up(): void
    {
        Schema::table('pets', function (Blueprint $table) {
            $table->char('tail_type', 1)->nullable()->after('tail_length');
            $table->string('tail_notes')->nullable()->after('tail_type');
            $table->char('coat_pattern', 1)->nullable()->after('coat_length');
            $table->char('ear_type', 1)->nullable()->after('coat_pattern');
            $table->string('eyes_color_2', 7)->nullable()->after('eyes_color');
            $table->decimal('weight_kg', 5, 2)->nullable()->after('size');
            $table->unsignedSmallInteger('height_cm')->nullable()->after('weight_kg');
        });
    }

    public function down(): void
    {
        Schema::table('pets', function (Blueprint $table) {
            $table->dropColumn([
                'tail_type',
                'tail_notes',
                'coat_pattern',
                'ear_type',
                'eyes_color_2',
                'weight_kg',
                'height_cm',
            ]);
        });
    }
};
