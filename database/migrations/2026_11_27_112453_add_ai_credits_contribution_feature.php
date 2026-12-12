<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Free AI credits as a contribution benefit, handled by GrantAiCredits.
     * Starts inactive and unpriced: an admin turns it on from the panel.
     */
    public function up(): void
    {
        DB::table('contribution_features')->updateOrInsert(
            ['key' => 'ai_credits'],
            [
                'name' => 'Créditos de IA',
                'description' => 'Créditos de regalo para usar el Buscador, la búsqueda por foto y los carteles con IA',
                'icon' => 'sparkles',
                'sort_order' => 90,
                'price' => 0,
                'is_purchasable' => false,
                'is_active' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('contribution_features')->where('key', 'ai_credits')->delete();
    }
};
