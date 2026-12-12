<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Every activated lost pet post is granted the essential emails (onboarding,
     * possible matches, sightings, match cases and the expiry reminder). The row gives
     * the grant its label on the post and lists it as included in the panel.
     */
    public function up(): void
    {
        DB::table('contribution_features')->updateOrInsert(
            ['key' => 'email_essentials'],
            [
                'name' => 'Avisos esenciales por email',
                'description' => 'Te escribimos con los primeros pasos, ante posibles coincidencias o avistamientos y cuando tu aviso está por vencer',
                'icon' => 'envelope',
                'sort_order' => 0,
                'price' => 0,
                'is_purchasable' => false,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('contribution_features')->where('key', 'email_essentials')->delete();
    }
};
