<?php

use App\Utils\Enums\TagFacet;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Tags predate facets, so every existing row carries a null type. They are
     * all descriptions of the animal itself, which is what the "marca" facet
     * covers, and that is also how the comparison engine reads an untyped tag.
     */
    public function up(): void
    {
        DB::table('tags')
            ->whereNull('type')
            ->update(['type' => TagFacet::Marca->value]);
    }

    /**
     * Not reversible: once stamped there is no way to tell a legacy tag from
     * one an admin deliberately filed under "marca".
     */
    public function down(): void
    {
        //
    }
};
