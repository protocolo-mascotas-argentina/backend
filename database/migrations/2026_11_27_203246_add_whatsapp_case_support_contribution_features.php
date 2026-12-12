<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * "Acompañamiento del caso vía WhatsApp" in two lengths, handled by
     * OpenWhatsAppCaseSupport. Sold on its own, outside every preset.
     */
    public function up(): void
    {
        foreach ($this->features() as $key => $feature) {
            DB::table('contribution_features')->updateOrInsert(
                ['key' => $key],
                [...$feature, 'created_at' => now(), 'updated_at' => now()]
            );
        }

        Cache::forget('contribution_features.v2');
    }

    public function down(): void
    {
        DB::table('contribution_features')->whereIn('key', array_keys($this->features()))->delete();

        Cache::forget('contribution_features.v2');
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function features(): array
    {
        return [
            'whatsapp_support_15d' => [
                'name' => 'Acompañamiento del caso vía WhatsApp por 15 días',
                'description' => 'Te escribimos por WhatsApp al empezar y al cerrar, y respondemos tus dudas sobre el caso durante 15 días.',
                'icon' => 'whatsapp',
                'sort_order' => 6,
                'price' => 15000,
                'duration_days' => 15,
                'is_purchasable' => true,
                'is_active' => true,
            ],
            'whatsapp_support_30d' => [
                'name' => 'Acompañamiento del caso vía WhatsApp por 30 días',
                'description' => 'Te escribimos por WhatsApp al empezar y al cerrar, y respondemos tus dudas sobre el caso durante 30 días.',
                'icon' => 'whatsapp',
                'sort_order' => 7,
                'price' => 25000,
                'duration_days' => 30,
                'is_purchasable' => true,
                'is_active' => true,
            ],
        ];
    }
};
