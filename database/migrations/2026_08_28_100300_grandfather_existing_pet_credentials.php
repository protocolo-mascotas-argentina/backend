<?php

use App\Utils\Enums\CredentialPlan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Cards issued during the free launch were promised "para siempre", which
     * we honour as ten years counted from the day they were registered.
     */
    public function up(): void
    {
        DB::table('pet_credentials')->update([
            'plan' => CredentialPlan::Legacy->value,
            'expires_at' => DB::raw('DATE_ADD(registered_at, INTERVAL 10 YEAR)'),
            'internal_notes' => DB::raw("CONCAT(COALESCE(internal_notes, ''), ' [IDM gratuito de lanzamiento: vigencia 10 años honrada]')"),
        ]);
    }

    public function down(): void
    {
        // Nothing to undo: the previous expiry was an arbitrary five years.
    }
};
