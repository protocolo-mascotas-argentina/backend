<?php

namespace Database\Factories;

use App\Models\Link;
use App\Models\LostPet;
use App\Utils\Enums\LinkPlatform;
use App\Utils\Enums\LinkSource;
use App\Utils\Enums\LinkStatus;
use App\Utils\Enums\LinkVisibility;
use Illuminate\Database\Eloquent\Factories\Factory;

class LinkFactory extends Factory
{
    protected $model = Link::class;

    public function definition(): array
    {
        $url = 'https://www.facebook.com/'.$this->faker->slug();

        return [
            'name' => 'Facebook',
            'url' => $url,
            'platform' => LinkPlatform::FACEBOOK,
            'linkable_type' => LostPet::class,
            'linkable_id' => LostPet::factory(),
            'status' => LinkStatus::SAFE,
            'visibility' => LinkVisibility::VISIBILITY_PUBLIC,
            'source' => LinkSource::OWNER,
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn () => [
            'name' => 'Otra fuente',
            'url' => 'https://'.$this->faker->domainName().'/aviso',
            'platform' => LinkPlatform::WEB,
            'status' => LinkStatus::UNVERIFIED,
            'visibility' => LinkVisibility::VISIBILITY_PRIVATE,
        ]);
    }
}
