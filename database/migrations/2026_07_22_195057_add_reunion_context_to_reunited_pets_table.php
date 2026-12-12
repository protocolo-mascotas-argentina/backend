<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('reunited_pets', function (Blueprint $table) {
            $table->string('source')->nullable()->after('story');
            $table->text('source_detail')->nullable()->after('source');
            $table->text('acknowledgements')->nullable()->after('source_detail');
            $table->longText('testimonial')->nullable()->after('acknowledgements');
            $table->string('testimonial_author')->nullable()->after('testimonial');
            $table->boolean('testimonial_consent')->default(false)->after('testimonial_author');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reunited_pets', function (Blueprint $table) {
            $table->dropColumn([
                'source',
                'source_detail',
                'acknowledgements',
                'testimonial',
                'testimonial_author',
                'testimonial_consent',
            ]);
        });
    }
};
