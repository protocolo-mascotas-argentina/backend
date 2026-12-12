<?php

namespace Tests\Unit;

use App\Services\ColorTranslatorService;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ColorTranslatorService::class)]
class ColorTranslatorServiceTest extends TestCase
{
    private ColorTranslatorService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new ColorTranslatorService;
    }

    // -------------------------------------------------------------------------
    // coatColorToHex
    // -------------------------------------------------------------------------

    public function test_coat_color_black_maps_to_hex(): void
    {
        $this->assertSame('#000000', $this->service->coatColorToHex('black'));
    }

    public function test_coat_color_merle_maps_to_hex(): void
    {
        $this->assertSame('#8099B2', $this->service->coatColorToHex('merle'));
    }

    public function test_coat_color_light_brown_maps_to_hex(): void
    {
        $this->assertSame('#B5651D', $this->service->coatColorToHex('light_brown'));
    }

    public function test_coat_color_unknown_label_returns_null(): void
    {
        $this->assertNull($this->service->coatColorToHex('rainbow'));
    }

    public function test_coat_color_is_case_insensitive(): void
    {
        $this->assertSame('#000000', $this->service->coatColorToHex('BLACK'));
    }

    // -------------------------------------------------------------------------
    // eyesColorToHex
    // -------------------------------------------------------------------------

    public function test_dog_eyes_deep_brown_maps_to_hex(): void
    {
        $this->assertSame('#5A3C28', $this->service->eyesColorToHex('deep_brown', 'D'));
    }

    public function test_dog_eyes_sky_blue_maps_to_hex(): void
    {
        $this->assertSame('#6495ED', $this->service->eyesColorToHex('sky_blue', 'D'));
    }

    public function test_cat_eyes_yellow_maps_to_hex(): void
    {
        $this->assertSame('#FFD700', $this->service->eyesColorToHex('yellow', 'C'));
    }

    public function test_cat_eyes_slate_blue_maps_to_hex(): void
    {
        $this->assertSame('#6A5ACD', $this->service->eyesColorToHex('slate_blue', 'C'));
    }

    public function test_eyes_color_defaults_to_dog_map(): void
    {
        // 'deep_brown' is a dog color — default species should resolve it
        $this->assertSame('#5A3C28', $this->service->eyesColorToHex('deep_brown'));
    }

    public function test_eyes_color_unknown_label_returns_null(): void
    {
        $this->assertNull($this->service->eyesColorToHex('crystal', 'D'));
    }

    // -------------------------------------------------------------------------
    // collarColorToHex
    // -------------------------------------------------------------------------

    public function test_collar_color_red_maps_to_hex(): void
    {
        $this->assertSame('#FF0000', $this->service->collarColorToHex('red'));
    }

    public function test_collar_color_beige_maps_to_hex(): void
    {
        $this->assertSame('#E5AA70', $this->service->collarColorToHex('beige'));
    }

    public function test_collar_color_unknown_returns_null(): void
    {
        $this->assertNull($this->service->collarColorToHex('neon'));
    }

    // -------------------------------------------------------------------------
    // hexToSpanish
    // -------------------------------------------------------------------------

    public function test_hex_to_spanish_black(): void
    {
        $this->assertSame('Negro', $this->service->hexToSpanish('#000000'));
    }

    public function test_hex_to_spanish_white(): void
    {
        $this->assertSame('Blanco', $this->service->hexToSpanish('#FFFFFF'));
    }

    public function test_hex_to_spanish_unknown_hex_returns_null(): void
    {
        $this->assertNull($this->service->hexToSpanish('#123456'));
    }

    // -------------------------------------------------------------------------
    // Convenience methods
    // -------------------------------------------------------------------------

    public function test_coat_color_to_spanish_black(): void
    {
        $this->assertSame('Negro', $this->service->coatColorToSpanish('black'));
    }

    public function test_coat_color_to_spanish_unknown_returns_null(): void
    {
        $this->assertNull($this->service->coatColorToSpanish('plaid'));
    }

    public function test_collar_color_to_spanish_red_returns_spanish_name(): void
    {
        // '#FF0000' is in color_labels as 'Rojo'
        $this->assertSame('Rojo', $this->service->collarColorToSpanish('red'));
    }
}
