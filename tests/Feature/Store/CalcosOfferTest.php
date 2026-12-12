<?php

namespace Tests\Feature\Store;

use App\View\Components\Store\CalcosOffer;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(CalcosOffer::class)]
class CalcosOfferTest extends TestCase
{
    private const THUMBNAIL = 'app/public/site/sections/calcos/ad-calcos-main.jpg';

    private ?string $originalThumbnail = null;

    protected function setUp(): void
    {
        parent::setUp();

        $path = storage_path(self::THUMBNAIL);

        if (File::exists($path)) {
            $this->originalThumbnail = File::get($path);
        }
    }

    protected function tearDown(): void
    {
        $path = storage_path(self::THUMBNAIL);

        if ($this->originalThumbnail !== null) {
            File::ensureDirectoryExists(dirname($path));
            File::put($path, $this->originalThumbnail);
        } else {
            File::delete($path);
        }

        parent::tearDown();
    }

    public function test_it_shows_a_photo_of_the_calco_when_one_is_available(): void
    {
        File::ensureDirectoryExists(dirname(storage_path(self::THUMBNAIL)));
        File::put(storage_path(self::THUMBNAIL), 'jpg');

        $this->component(CalcosOffer::class, ['context' => CalcosOffer::REUNITED])
            ->assertSee('Calco adhesiva de Misión Mascota')
            ->assertSee(asset('storage/site/sections/calcos/ad-calcos-main.jpg'), false)
            ->assertDontSee('🏷️');
    }

    public function test_it_falls_back_to_an_icon_without_the_photo(): void
    {
        File::delete(storage_path(self::THUMBNAIL));

        $this->component(CalcosOffer::class, ['context' => CalcosOffer::LOST])
            ->assertSee('🏷️')
            ->assertDontSee('Calco adhesiva de Misión Mascota');
    }

    public function test_each_moment_has_its_own_copy_and_whatsapp_message(): void
    {
        $this->component(CalcosOffer::class, ['context' => CalcosOffer::LOST])
            ->assertSee('Calcos para tu barrio')
            ->assertSee(urlencode('Acabo de publicar una mascota perdida'), false);

        $this->component(CalcosOffer::class, ['context' => CalcosOffer::FOUND])
            ->assertSee('¿Sumás calcos?')
            ->assertSee(urlencode('Acabo de publicar una mascota encontrada'), false);

        $this->component(CalcosOffer::class, ['context' => CalcosOffer::REUNITED])
            ->assertSee('¿Querés ayudar a que otras vuelvan?')
            ->assertSee(urlencode('Mi mascota volvió a casa'), false);
    }
}
