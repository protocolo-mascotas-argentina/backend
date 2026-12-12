<?php

namespace Tests\Feature;

use App\Http\Controllers\PrivacyPolicyController;
use App\Services\Legal\LegalDocumentArchive;
use App\Services\Legal\TermsArchive;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PrivacyPolicyController::class)]
#[CoversClass(LegalDocumentArchive::class)]
class PrivacyPolicyPageTest extends TestCase
{
    public function test_the_policy_declares_every_data_flow_the_site_actually_has(): void
    {
        $this->get(route('privacy'))
            ->assertOk()
            ->assertSee('Reportes de teléfono')
            ->assertSee('Búsqueda web e importaciones de redes sociales')
            ->assertSee('Transferencia internacional')
            ->assertSee('Inteligencia artificial')
            ->assertSee('Google Analytics')
            ->assertSee('info@misionmascota.org');
    }

    public function test_the_policy_says_what_deleting_an_account_really_does(): void
    {
        $this->get(route('privacy'))
            ->assertOk()
            ->assertSee('Tus publicaciones no se borran')
            ->assertSee('se desvinculan de tu cuenta');
    }

    public function test_the_policy_does_not_claim_a_tracker_that_was_removed(): void
    {
        $this->get(route('privacy'))
            ->assertOk()
            ->assertSee('No cargamos el SDK de Facebook');
    }

    public function test_the_policy_offers_its_own_version_list(): void
    {
        $this->get(route('privacy'))
            ->assertOk()
            ->assertSee(route('privacy.versions'), false);
    }

    public function test_an_unknown_version_is_not_found(): void
    {
        $this->get(route('privacy.version', ['version' => '1999-01-01']))->assertNotFound();
    }

    /**
     * The guard: a published document whose newest snapshot no longer matches
     * would ship without a record of the version it replaced.
     */
    public function test_every_live_document_has_been_archived(): void
    {
        $this->assertFalse(
            app(TermsArchive::class)->needsSnapshot(),
            'Los términos cambiaron sin archivarse. Corré: php artisan app:archive-legal-documents',
        );
    }
}
