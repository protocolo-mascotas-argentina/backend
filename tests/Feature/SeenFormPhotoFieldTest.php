<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The sighting forms send the photo with the form itself, so the coordinates
 * have to be read in the browser before the photo is shrunk.
 */
#[CoversNothing]
class SeenFormPhotoFieldTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * @return array<string, array{0: string}>
     */
    public static function sightingForms(): array
    {
        return [
            'perros' => ['seen-dogs.create'],
            'gatos' => ['seen-cats.create'],
            'animales' => ['seen-pets.create'],
        ];
    }

    private function render(string $route): string
    {
        return $this->actingAs(User::factory()->create())
            ->get(route($route))
            ->assertOk()
            ->getContent();
    }

    #[DataProvider('sightingForms')]
    public function test_the_form_posts_the_coordinates_read_from_the_photo(string $route): void
    {
        $html = $this->render($route);

        $this->assertStringContainsString('name="gps_latitude"', $html);
        $this->assertStringContainsString('name="gps_longitude"', $html);
        $this->assertStringContainsString('window.preparePhotoField(', $html);
        $this->assertStringContainsString("latitudeField: 'gps_latitude'", $html);
    }

    #[DataProvider('sightingForms')]
    public function test_the_photo_is_shrunk_before_the_form_is_sent(string $route): void
    {
        $html = $this->render($route);

        $this->assertStringContainsString(
            'optimizeOverMb: '.(int) config('biz.form_photos.optimize_over_mb'),
            $html
        );
        $this->assertStringContainsString(
            'maxSizeMb: '.(int) config('biz.form_photos.max_size_mb'),
            $html
        );
        $this->assertStringContainsString('window.photoFieldReady()', $html);
    }

    public function test_the_exif_parser_is_no_longer_pulled_from_a_cdn(): void
    {
        $this->assertStringNotContainsString(
            'cdn.jsdelivr.net/npm/exifreader',
            $this->render('seen-pets.create')
        );
    }
}
