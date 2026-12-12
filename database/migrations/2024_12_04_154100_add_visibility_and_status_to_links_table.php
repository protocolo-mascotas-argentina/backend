<?php

use App\Utils\Enums\LinkStatus;
use App\Utils\Enums\LinkVisibility;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('links', function (Blueprint $table) {
            $table->char('visibility', 1)->default(LinkVisibility::VISIBILITY_PRIVATE->value);
            $table->char('status', 1)->default(LinkStatus::UNVERIFIED->value);
        });
    }

    public function down()
    {
        Schema::table('links', function (Blueprint $table) {
            $table->dropColumn('visibility');
            $table->dropColumn('status');
        });
    }
};
