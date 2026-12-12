<?php

use App\Utils\Enums\LinkSource;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('links', function (Blueprint $table) {
            $table->string('url', 500)->change();
            $table->char('platform', 1)->nullable()->after('url');
            $table->char('source', 1)->default(LinkSource::FORM->value)->after('status');
            $table->foreignId('created_by_user_id')->nullable()->after('source')->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by_user_id')->nullable()->after('created_by_user_id')->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable()->after('reviewed_by_user_id');
            $table->unsignedInteger('clicks')->default(0)->after('reviewed_at');
            $table->timestamp('last_clicked_at')->nullable()->after('clicks');
            $table->softDeletes();

            $table->index(['linkable_type', 'linkable_id'], 'links_linkable_index');
            $table->index(['status', 'visibility'], 'links_status_visibility_index');
        });
    }

    public function down(): void
    {
        Schema::table('links', function (Blueprint $table) {
            $table->dropIndex('links_linkable_index');
            $table->dropIndex('links_status_visibility_index');
            $table->dropConstrainedForeignId('created_by_user_id');
            $table->dropConstrainedForeignId('reviewed_by_user_id');
            $table->dropColumn([
                'platform',
                'source',
                'reviewed_at',
                'clicks',
                'last_clicked_at',
                'deleted_at',
            ]);
            $table->string('url', 255)->change();
        });
    }
};
