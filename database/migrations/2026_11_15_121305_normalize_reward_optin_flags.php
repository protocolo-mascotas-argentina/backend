<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * `reward_optin` is now cast to boolean, which would read a raw 'N' as true.
     * Rewrite any form-style Y/N left in the column as the 1/0 the processors store.
     */
    public function up(): void
    {
        foreach (['lost_pets', 'found_pets', 'seen_pets'] as $table) {
            DB::table($table)->where('reward_optin', 'Y')->update(['reward_optin' => '1']);
            DB::table($table)->where('reward_optin', 'N')->update(['reward_optin' => '0']);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
