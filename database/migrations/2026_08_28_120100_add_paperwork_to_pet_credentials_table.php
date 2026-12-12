<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The paperwork side of an IDM: what other records exist about this animal
     * and where. It belongs to the document, not to the animal.
     */
    public function up(): void
    {
        Schema::table('pet_credentials', function (Blueprint $table) {
            $table->string('tattoo_code')->nullable()->after('microchip_registered_at');
            $table->date('sterilized_at')->nullable()->after('tattoo_code');
            $table->string('sterilized_by')->nullable()->after('sterilized_at');
            $table->string('health_book_number')->nullable()->after('sterilized_by');
            $table->date('rabies_vaccinated_at')->nullable()->after('health_book_number');
        });
    }

    public function down(): void
    {
        Schema::table('pet_credentials', function (Blueprint $table) {
            $table->dropColumn([
                'tattoo_code',
                'sterilized_at',
                'sterilized_by',
                'health_book_number',
                'rabies_vaccinated_at',
            ]);
        });
    }
};
