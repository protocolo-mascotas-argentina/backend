<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Checkout and payments were removed: every feature is free. Drops the order,
 * contribution, boost, shop and AI credit tables, the payment columns on posts
 * and credentials, and the permissions only those screens used. Lost posts keep
 * when they went live as `published_at`. Irreversible on purpose: back up first.
 */
return new class extends Migration
{
    /**
     * @var list<string>
     */
    private const TABLES = [
        'ai_credit_transactions',
        'ai_credit_orders',
        'ai_credit_wallets',
        'ai_consents',
        'contrib_tier_feature',
        'contribution_feature_grants',
        'contribution_features',
        'contribution_tiers',
        'extras_funnel_events',
        'withdrawal_requests',
        'order_items',
        'orders',
        'service_products',
        'post_boosts',
        'shop_articles',
        'banking_details',
    ];

    /**
     * @var list<string>
     */
    private const LOST_PET_COLUMNS = [
        'bg_paid_at',
        'plan',
        'payment_method',
        'payment_url',
        'mp_preapproval_id',
        'subscription_status',
        'subscription_next_charge_at',
        'subscription_cancelled_at',
        'paid_at',
        'paid_until',
        'upsell_source',
        'checkout_started_at',
        'contribution_amount',
        'contribution_tier',
        'contribution_features',
        'post_days',
        'boost_days',
        'contribution_snapshot',
    ];

    /**
     * @var list<string>
     */
    private const PERMISSIONS = [
        'manage contribution tiers',
        'manage service products',
        'manage whatsapp support',
    ];

    public function up(): void
    {
        Schema::table('lost_pets', function (Blueprint $table): void {
            $table->renameColumn('published_free_at', 'published_at');
        });

        if (Schema::hasColumn('lost_pets', 'paid_at')) {
            DB::table('lost_pets')->whereNull('published_at')->whereNotNull('paid_at')->update(['published_at' => DB::raw('paid_at')]);
        }

        $this->dropForeignIfExists('pet_credentials', 'order_id');
        $this->dropForeignIfExists('pet_credential_revisions', 'order_id');
        $this->dropForeignIfExists('web_search_schedules', 'billed_user_id');

        if (Schema::hasColumn('web_search_schedules', 'billed_user_id')) {
            DB::table('web_search_schedules')->whereNotNull('billed_user_id')->update(['enabled' => false]);
        }

        Schema::disableForeignKeyConstraints();

        foreach (self::TABLES as $table) {
            Schema::dropIfExists($table);
        }

        Schema::enableForeignKeyConstraints();

        $this->dropColumns('lost_pets', self::LOST_PET_COLUMNS);
        $this->dropColumns('found_pets', ['bg_paid_at']);
        $this->dropColumns('seen_pets', ['bg_paid_at']);
        $this->dropColumns('pet_credentials', ['order_id', 'paid_at', 'free_correction_used_at']);
        $this->dropColumns('pet_credential_revisions', ['order_id', 'fee_waived']);
        $this->dropColumns('users', ['ai_consented_at', 'ai_consent_version']);
        $this->dropColumns('web_search_schedules', ['billed_user_id', 'paused_for_credits_at']);

        Permission::query()->whereIn('name', self::PERMISSIONS)->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void {}

    /**
     * @param  list<string>  $columns
     */
    private function dropColumns(string $table, array $columns): void
    {
        $existing = array_values(array_filter($columns, fn (string $column): bool => Schema::hasColumn($table, $column)));

        if ($existing === []) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($existing): void {
            $blueprint->dropColumn($existing);
        });
    }

    private function dropForeignIfExists(string $table, string $column): void
    {
        $foreignKeys = collect(Schema::getForeignKeys($table))
            ->filter(fn (array $key): bool => $key['columns'] === [$column]);

        foreach ($foreignKeys as $key) {
            Schema::table($table, function (Blueprint $blueprint) use ($key): void {
                $blueprint->dropForeign($key['name']);
            });
        }
    }
};
