<?php

use App\Enums\WebSearchIntent;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\WebSearchSchedule;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('web_search_schedules', function (Blueprint $table): void {
            $table->id();
            $table->morphs('post');
            $table->foreignId('pet_id')->nullable()->constrained()->nullOnDelete();
            $table->string('intent');
            $table->boolean('enabled')->default(false);
            $table->string('frequency')->default('daily');
            $table->timestamp('last_run_at')->nullable();
            $table->timestamps();

            $table->unique(['post_type', 'post_id', 'intent']);
        });

        $this->backfill(LostPet::class);
        $this->backfill(FoundPet::class);
    }

    /**
     * Seed per-intent schedules from the legacy single-column web-search flags.
     *
     * @param  class-string<LostPet|FoundPet>  $postClass
     */
    private function backfill(string $postClass): void
    {
        foreach (WebSearchIntent::forPostType($postClass) as $intent) {
            $postClass::query()
                ->select(['id', 'petable_id', 'web_search_enabled', 'web_search_frequency', 'web_searched_at'])
                ->chunkById(200, function ($posts) use ($postClass, $intent): void {
                    foreach ($posts as $post) {
                        WebSearchSchedule::query()->updateOrCreate(
                            [
                                'post_type' => $postClass,
                                'post_id' => $post->id,
                                'intent' => $intent->value,
                            ],
                            [
                                'pet_id' => $post->petable_id,
                                'enabled' => (bool) $post->web_search_enabled,
                                'frequency' => $post->web_search_frequency ?: $intent->defaultFrequency()->value,
                                'last_run_at' => $post->web_searched_at,
                            ],
                        );
                    }
                });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('web_search_schedules');
    }
};
