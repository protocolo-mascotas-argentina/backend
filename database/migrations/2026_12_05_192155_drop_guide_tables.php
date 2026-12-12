<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * The guide pivot was reverted: drop the tables its migrations created where they already ran,
 * the `manage guide` permission the seeder granted and the records of the removed migrations. Irreversible on purpose.
 */
return new class extends Migration
{
    /**
     * @var list<string>
     */
    private const TABLES = [
        'guide_page_views',
        'guide_sessions',
        'guide_orders',
        'guide_step_completions',
        'guide_profiles',
        'guide_steps',
        'case_archive_stats',
        'archived_testimonials',
    ];

    /**
     * Table and settings migrations of the guide pivot, whose files no longer exist.
     *
     * @var list<string>
     */
    private const REMOVED_MIGRATIONS = [
        '2026_12_05_122325_create_guide_steps_table',
        '2026_12_05_122326_create_guide_profiles_table',
        '2026_12_05_122327_create_guide_step_completions_table',
        '2026_12_05_122330_create_guide_settings',
        '2026_12_05_123713_create_guide_orders_table',
        '2026_12_05_123714_create_guide_sessions_table',
        '2026_12_05_123716_add_sales_to_guide_settings',
        '2026_12_05_124936_create_sunset_settings',
        '2026_12_05_125744_add_engagement_to_guide_profiles_table',
        '2026_12_05_125745_create_guide_page_views_table',
        '2026_12_05_130645_create_case_archive_tables',
        '2026_12_05_130646_add_purged_at_to_sunset_settings',
    ];

    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        foreach (self::TABLES as $table) {
            Schema::dropIfExists($table);
        }

        Schema::enableForeignKeyConstraints();

        Permission::query()->where('name', 'manage guide')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        DB::table(config('database.migrations'))->whereIn('migration', self::REMOVED_MIGRATIONS)->delete();
    }

    public function down(): void {}
};
