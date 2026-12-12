<?php

namespace Tests\Feature\Seguimiento;

use App\Http\Controllers\Seguimiento\SeguimientoController;
use App\Models\Announcement;
use App\Models\Contact;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\AnnouncementType;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(SeguimientoController::class)]
class ShellTest extends TestCase
{
    use RefreshDatabase;

    public function test_anonymous_can_load_shell(): void
    {
        $response = $this->get('/seguimiento');

        $response->assertOk();
        $response->assertSee('manifest.webmanifest', false);
        $response->assertSee('csrf-token', false);
        $response->assertSee('Instalar app', false);
        $response->assertSee('Estás como invitado, iniciá sesión para ver la información completa.', false);
        $response->assertSee('Iniciar sesión', false);
        $response->assertSee('Invitar un Cafecito', false);
        $response->assertDontSee('Ver tienda', false);
        $response->assertSee('El soporte por WhatsApp es exclusivo para miembros con sesión iniciada.', false);
    }

    public function test_authenticated_user_sees_green_check_banner(): void
    {
        config(['biz.whatsapp_support_phone' => '5491155551234']);

        /** @var User $user */
        $user = User::factory()->createOne();

        $response = $this->actingAs($user)->get('/seguimiento');

        $response->assertOk();
        $response->assertSee('✅ Sesión iniciada. Estás viendo la información completa.', false);
        $response->assertDontSee('Estás como invitado, iniciá sesión para ver la información completa.', false);
        $response->assertSee('Soporte por WhatsApp', false);
        $response->assertDontSee('El soporte por WhatsApp es exclusivo para miembros con sesión iniciada.', false);
    }

    public function test_shell_renders_install_hints_for_ios_and_firefox_android(): void
    {
        $response = $this->get('/seguimiento');

        $response->assertOk();
        $response->assertSee('Agregar a pantalla de inicio', false);
        $response->assertSee('Agregar a pantalla principal', false);
        $response->assertSee('Instalar app', false);
    }

    public function test_shell_displays_followup_limit_legend(): void
    {
        $response = $this->get('/seguimiento');

        $response->assertOk();
        $response->assertSee('Podés seguir hasta', false);
        $response->assertSee('Ver no coincidencias', false);
    }

    public function test_shell_includes_post_status_banners(): void
    {
        $response = $this->get('/seguimiento');

        $response->assertOk();
        $response->assertSee('Tu publicación está activa', false);
        $response->assertSee('Tu publicación está detenida', false);
    }

    public function test_owner_pets_appear_in_bootstrap_payload(): void
    {
        /** @var User $user */
        $user = User::factory()->createOne();
        $pet = Pet::factory()->create(['name' => 'Rocky']);
        LostPet::factory()->create([
            'contact_id' => Contact::factory(),
            'location_id' => Location::factory(),
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->get('/seguimiento');

        $response->assertOk();
        $response->assertSee('Rocky', false);
    }

    public function test_shell_supports_direct_follow_route_with_bootstrap_mmn(): void
    {
        $response = $this->get('/seguimiento/707');

        $response->assertOk();
        $response->assertSee('directFollowMmn', false);
        $response->assertSee('707', false);
    }

    public function test_shell_renders_seo_meta_for_base_and_direct_routes(): void
    {
        $baseResponse = $this->get('/seguimiento');
        $baseResponse->assertOk();
        $baseResponse->assertSee(route('seguimiento.index'), false);

        $directResponse = $this->get('/seguimiento/707');
        $directResponse->assertOk();
        $directResponse->assertSee(route('seguimiento.pet', ['petId' => 707]), false);
    }

    public function test_service_worker_background_poll_reads_the_state_the_page_mirrors(): void
    {
        $pageStore = (string) file_get_contents(resource_path('js/seguimiento/store.js'));

        $this->assertStringContainsString('"seguimiento-state"', $pageStore);
        $this->assertStringContainsString('"/seguimiento/state.json"', $pageStore);

        $response = $this->get('/seguimiento/sw.js');

        $response->assertOk();
        $response->assertSee("const STATE_CACHE = 'seguimiento-state';", false);
        $response->assertSee("caches.match('/seguimiento/state.json')", false);
    }

    public function test_manifest_uses_default_app_name_for_anonymous_users(): void
    {
        $response = $this->get('/seguimiento/manifest.webmanifest');

        $response->assertOk();
        $response->assertJsonPath('name', 'MM Seguimiento');
        $response->assertJsonPath('short_name', 'MM Seguimiento');
    }

    public function test_manifest_uses_first_lost_pet_name_for_authenticated_users(): void
    {
        /** @var User $user */
        $user = User::factory()->createOne();

        $firstPet = Pet::factory()->create(['name' => 'Luna']);
        LostPet::factory()->create([
            'pet_name' => 'Luna',
            'contact_id' => Contact::factory(),
            'location_id' => Location::factory(),
            'petable_id' => $firstPet->id,
            'petable_type' => Pet::class,
            'user_id' => $user->id,
        ]);

        $secondPet = Pet::factory()->create(['name' => 'Mora']);
        LostPet::factory()->create([
            'pet_name' => 'Mora',
            'contact_id' => Contact::factory(),
            'location_id' => Location::factory(),
            'petable_id' => $secondPet->id,
            'petable_type' => Pet::class,
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->get('/seguimiento/manifest.webmanifest');

        $response->assertOk();
        $response->assertJsonPath('name', 'MM Luna');
        $response->assertJsonPath('short_name', 'MM Luna');
    }

    public function test_shell_shows_only_recent_system_announcements_below_pets_listing(): void
    {
        $now = Carbon::now();

        $recentMessages = [
            'Anuncio reciente A',
            'Anuncio reciente B',
            'Anuncio reciente C',
            'Anuncio reciente D',
        ];

        foreach ($recentMessages as $index => $message) {
            $announcement = Announcement::query()->create([
                'type' => AnnouncementType::INFO->value,
                'message' => $message,
                'start_date' => $now->copy()->subDay(),
                'end_date' => $now->copy()->addDays(3),
            ]);

            $announcement->forceFill([
                'created_at' => $now->copy()->subHours($index),
                'updated_at' => $now->copy()->subHours($index),
            ])->save();
        }

        $oldAnnouncement = Announcement::query()->create([
            'type' => AnnouncementType::INFO->value,
            'message' => 'Anuncio viejo',
            'start_date' => $now->copy()->subDays(20),
            'end_date' => $now->copy()->addDays(3),
        ]);

        $oldAnnouncement->forceFill([
            'created_at' => $now->copy()->subDays(20),
            'updated_at' => $now->copy()->subDays(20),
        ])->save();

        $response = $this->get('/seguimiento');

        $response->assertOk();
        $response->assertSeeInOrder(['Tus mascotas seguidas', 'Avisos del sistema'], false);
        $response->assertSee('Anuncio reciente A', false);
        $response->assertSee('Anuncio reciente B', false);
        $response->assertSee('Anuncio reciente C', false);
        $response->assertDontSee('Anuncio reciente D', false);
        $response->assertDontSee('Anuncio viejo', false);
    }
}
