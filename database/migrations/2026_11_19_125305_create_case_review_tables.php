<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('case_review_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lost_pet_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('number');
            $table->string('status', 16)->default('building');
            $table->foreignId('requested_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('window_from')->nullable();
            $table->dateTime('window_to')->nullable();
            $table->unsignedSmallInteger('radius_km')->nullable();
            $table->unsignedInteger('scanned_count')->default(0);
            $table->unsignedInteger('items_count')->default(0);
            $table->unsignedInteger('photo_pairs_scored')->default(0);
            $table->json('stats')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('built_at')->nullable();
            $table->timestamps();

            $table->unique(['lost_pet_id', 'number']);
        });

        Schema::create('case_review_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('case_review_run_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 8);
            $table->unsignedBigInteger('counterpart_id');
            $table->unsignedInteger('position');
            $table->string('tier', 12);
            $table->json('reasons');
            $table->boolean('needs_decision')->default(false);
            $table->boolean('urgent')->default(false);
            $table->boolean('has_photo')->default(false);
            $table->float('photo_score')->nullable();
            $table->unsignedTinyInteger('trait_match')->nullable();
            $table->unsignedBigInteger('comparison_id')->nullable();
            $table->unsignedBigInteger('best_lost_media_id')->nullable();
            $table->unsignedBigInteger('best_counterpart_media_id')->nullable();
            $table->unsignedInteger('distance_km')->nullable();
            $table->dateTime('occurred_at')->nullable();
            $table->timestamp('counterpart_updated_at')->nullable();
            $table->json('details')->nullable();

            $table->unique(['case_review_run_id', 'kind', 'counterpart_id']);
            $table->index(['case_review_run_id', 'position']);
        });

        Schema::create('case_review_marks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('case_review_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('decision', 16);
            $table->timestamps();

            $table->unique(['case_review_item_id', 'user_id']);
            $table->index(['user_id', 'case_review_item_id']);
        });

        Schema::create('case_review_spares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lost_pet_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 8);
            $table->unsignedBigInteger('counterpart_id');
            $table->foreignId('case_review_item_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('by_staff')->default(false);
            $table->boolean('urgent')->default(false);
            $table->string('status', 12)->default('open');
            $table->foreignId('handled_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();

            $table->unique(['lost_pet_id', 'kind', 'counterpart_id', 'user_id'], 'case_review_spares_pair_user_unique');
            $table->index(['status', 'by_staff', 'created_at']);
        });

        Schema::create('case_review_viewers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lost_pet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('seconds_watched')->default(0);
            $table->timestamp('last_watched_at')->nullable();
            $table->timestamps();

            $table->unique(['lost_pet_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('case_review_viewers');
        Schema::dropIfExists('case_review_spares');
        Schema::dropIfExists('case_review_marks');
        Schema::dropIfExists('case_review_items');
        Schema::dropIfExists('case_review_runs');
    }
};
