<?php

namespace Database\Factories;

use App\Models\ExternalPost;
use App\Utils\Enums\ExternalPostStatus;
use App\Utils\Enums\Source;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ExternalPostFactory extends Factory
{
    protected $model = ExternalPost::class;

    public function definition(): array
    {
        $shortcode = Str::random(11);

        return [
            'source' => Source::Instagram->value,
            'external_id' => $shortcode,
            'original_url' => "https://www.instagram.com/p/{$shortcode}/",
            'handle' => $this->faker->userName(),
            'apify_run_id' => Str::random(17),
            'raw' => [
                'shortCode' => $shortcode,
                'caption' => $this->faker->sentence(),
                'images' => [$this->faker->imageUrl()],
                'latestComments' => [],
            ],
            'status' => ExternalPostStatus::Pending->value,
            'imported_at' => now(),
        ];
    }
}
