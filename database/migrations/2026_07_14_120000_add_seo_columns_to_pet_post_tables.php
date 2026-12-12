<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @var array<int, string>
     */
    private array $tables = ['lost_pets', 'found_pets', 'seen_pets'];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->string('seo_title')->nullable()->after('additional_notes');
                $table->string('seo_description')->nullable()->after('seo_title');
                $table->text('seo_body')->nullable()->after('seo_description');
                $table->timestamp('seo_generated_at')->nullable()->after('seo_body');
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->dropColumn(['seo_title', 'seo_description', 'seo_body', 'seo_generated_at']);
            });
        }
    }
};
