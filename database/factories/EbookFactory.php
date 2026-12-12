<?php

namespace Database\Factories;

use App\Utils\Enums\EbookStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Ebook>
 */
class EbookFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->sentence();

        $chapters = [];
        $content = '';
        $numChapters = fake()->numberBetween(3, 8);

        for ($i = 1; $i <= $numChapters; $i++) {
            $chapterTitle = fake()->sentence(3);
            $chapters[] = [
                'id' => Str::slug($chapterTitle),
                'title' => $chapterTitle,
                'order' => $i - 1,
            ];
            $content .= "## {$chapterTitle}\n\n";
            $content .= fake()->paragraphs(fake()->numberBetween(3, 6), true)."\n\n";
        }

        return [
            'author_id' => \App\Models\User::factory(),
            'title' => $title,
            'slug' => Str::slug($title),
            'description' => fake()->paragraph(),
            'content' => $content,
            'chapters' => $chapters,
            'meta_title' => null,
            'meta_description' => null,
            'estimated_reading_minutes' => fake()->numberBetween(5, 60),
            'status' => EbookStatus::Draft,
            'published_at' => null,
        ];
    }

    /**
     * Indicate that the ebook is published.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => EbookStatus::Published,
            'published_at' => now()->subDays(fake()->numberBetween(1, 30)),
        ]);
    }

    /**
     * Indicate that the ebook is archived.
     */
    public function archived(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => EbookStatus::Archived,
            'published_at' => now()->subDays(fake()->numberBetween(30, 90)),
        ]);
    }
}
