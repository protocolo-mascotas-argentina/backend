<?php

use App\Enums\WebSearchIntent;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('web_sightings', function (Blueprint $table): void {
            $table->string('intent')->default(WebSearchIntent::Origin->value)->after('pet_id');
            $table->string('extracted_name')->nullable()->after('matched');
            $table->string('extracted_owner')->nullable()->after('extracted_name');
            $table->string('extracted_contact')->nullable()->after('extracted_owner');
            $table->string('extracted_reward')->nullable()->after('extracted_contact');
        });

        DB::table('web_sightings')->update(['intent' => WebSearchIntent::Origin->value]);

        Schema::table('web_sightings', function (Blueprint $table): void {
            $table->unique(['pet_id', 'intent', 'url_hash']);
            $table->index('intent');
        });

        Schema::table('web_sightings', function (Blueprint $table): void {
            $table->dropUnique(['pet_id', 'url_hash']);
        });
    }

    public function down(): void
    {
        Schema::table('web_sightings', function (Blueprint $table): void {
            $table->unique(['pet_id', 'url_hash']);
        });

        Schema::table('web_sightings', function (Blueprint $table): void {
            $table->dropUnique(['pet_id', 'intent', 'url_hash']);
            $table->dropIndex(['intent']);
            $table->dropColumn(['intent', 'extracted_name', 'extracted_owner', 'extracted_contact', 'extracted_reward']);
        });
    }
};
