<?php

namespace Tests\Feature;

use App\Http\Controllers\TermsAndConditionsController;
use App\Services\Legal\TermsArchive;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(TermsAndConditionsController::class)]
#[CoversClass(TermsArchive::class)]
class TermsPageTest extends TestCase
{
    public function test_the_terms_page_renders_the_paid_service_chapters(): void
    {
        $this->get(route('terms'))
            ->assertOk()
            ->assertSee('IDM · Identificación de Mascota')
            ->assertSee('Botón de arrepentimiento')
            ->assertSee('info@misionmascota.org');
    }

    public function test_the_terms_page_offers_the_withdrawal_button_and_the_version_list(): void
    {
        $this->get(route('terms'))
            ->assertOk()
            ->assertSee(route('withdrawal.create'), false)
            ->assertSee(route('terms.versions'), false);
    }

    public function test_archiving_keeps_the_version_a_family_agreed_to(): void
    {
        Storage::fake('legal');
        Storage::disk('legal')->put('terms-and-conditions.md', "# Términos\n\nVersión de prueba.");

        $archive = app(TermsArchive::class);
        $version = $archive->snapshot();

        $this->assertNotNull($version);
        $this->assertTrue($archive->has($version));
        $this->assertStringContainsString('Versión de prueba', (string) $archive->read($version));

        $this->get(route('terms.version', ['version' => $version]))
            ->assertOk()
            ->assertSee('Versión de prueba');

        $this->get(route('terms.versions'))
            ->assertOk()
            ->assertSee('Versiones anteriores');
    }

    public function test_archiving_twice_without_a_change_keeps_one_version(): void
    {
        Storage::fake('legal');
        Storage::disk('legal')->put('terms-and-conditions.md', "# Términos\n\nVersión de prueba.");

        $archive = app(TermsArchive::class);

        $this->assertNotNull($archive->snapshot());
        $this->assertNull($archive->snapshot());
        $this->assertCount(1, $archive->versions());
    }

    public function test_an_unknown_version_is_not_found(): void
    {
        $this->get(route('terms.version', ['version' => '1999-01-01']))->assertNotFound();
    }
}
