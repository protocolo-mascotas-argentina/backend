<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A reunion shows on the wall from its ReunitedPet record or, lacking one,
     * from the post marked as reunited, so every card subject can be hidden and
     * remembers the last reaction milestone its owner heard about.
     *
     * @var array<int, string>
     */
    private array $tables = ['reunited_pets', 'lost_pets', 'found_pets'];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->timestamp('reunions_wall_hidden_at')->nullable();
                $table->unsignedSmallInteger('reunions_wall_milestone')->default(0);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn(['reunions_wall_hidden_at', 'reunions_wall_milestone']);
            });
        }
    }
};
