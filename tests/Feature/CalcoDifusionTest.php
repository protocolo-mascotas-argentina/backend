<?php

namespace Tests\Feature;

use App\Http\Controllers\Store\CalcoDifusionController;
use App\Http\Controllers\Store\CalcoDifusorController;
use App\Http\Requests\StoreCalcoDifusorRequest;
use App\Mail\CalcoDifusorWelcome;
use App\Models\CalcoDifusor;
use App\Models\User;
use App\Settings\IntakeSettings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(CalcoDifusionController::class)]
#[CoversClass(CalcoDifusorController::class)]
#[CoversClass(StoreCalcoDifusorRequest::class)]
#[CoversClass(CalcoDifusorWelcome::class)]
class CalcoDifusionTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    public function test_the_guide_is_public_and_spells_out_what_we_give_and_what_we_dont(): void
    {
        $this->get(route('store.calcos.difusion'))
            ->assertOk()
            ->assertSee('Llevá las calcos')
            ->assertSee('Qué decir al entrar')
            ->assertSee('¿Cuesta algo?')
            ->assertSee('En espacio público: postes, paredes, carteles, paradas')
            ->assertSee('No hay pago, comisión ni reintegro')
            ->assertSee('El local no recibe animales encontrados ni es punto de contacto.')
            ->assertSee('Iniciá sesión para sumarte')
            ->assertSee(route('store.calcos.print'), false);
    }

    public function test_guests_joining_are_sent_to_log_in(): void
    {
        $this->get(route('store.calcos.difusion.join'))->assertRedirect(route('login'));
        $this->post(route('store.calcos.difusion.difusor.store'), $this->payload())->assertRedirect(route('login'));
    }

    public function test_signing_up_stores_the_area_logs_it_and_sends_the_guide_once(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('store.calcos.difusion.difusor.store'), $this->payload(['needs_calcos' => '1', 'phone' => '']))
            ->assertRedirect(route('store.calcos.difusion').'#sumarte')
            ->assertSessionHas('difusion');

        $difusor = $user->calcoDifusor()->sole();
        $this->assertSame('Villa Crespo', $difusor->zone);
        $this->assertTrue($difusor->needs_calcos);
        $this->assertNull($difusor->phone);
        $this->assertDatabaseHas('activity_log', ['subject_type' => CalcoDifusor::class, 'subject_id' => $difusor->id]);
        Mail::assertSent(CalcoDifusorWelcome::class, fn (CalcoDifusorWelcome $mail): bool => $mail->hasTo($user->email)
            && str_contains($mail->render(), 'Villa Crespo, CABA')
            && str_contains($mail->render(), 'Nos contaste que necesitás calcos'));

        $this->actingAs($user)->post(route('store.calcos.difusion.difusor.store'), $this->payload(['zone' => 'Palermo', 'needs_calcos' => '0']));

        $this->assertSame('Palermo', $difusor->refresh()->zone);
        $this->assertFalse($difusor->needs_calcos);
        $this->assertSame(1, CalcoDifusor::query()->count());
        Mail::assertSentCount(1);

        $this->actingAs($user)->get(route('store.calcos.difusion'))
            ->assertSee('Estás anotado/a en Palermo, CABA')
            ->assertSee('Dejar de participar');
    }

    public function test_validation_speaks_spanish_and_never_asks_for_an_address(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('store.calcos.difusion.difusor.store'), $this->payload(['zone' => '', 'province' => 'Narnia', 'phone' => 'llamame']))
            ->assertSessionHasErrors([
                'zone' => 'Contanos tu barrio o una esquina cercana.',
                'province' => 'Elegí una provincia de la lista.',
                'phone' => 'Revisá el teléfono: solo números, espacios y +.',
            ]);

        $this->get(route('store.calcos.difusion'))->assertSee('Nunca pedimos tu dirección');
    }

    public function test_leaving_deletes_the_row(): void
    {
        $difusor = CalcoDifusor::factory()->create();

        $this->actingAs($difusor->user)->delete(route('store.calcos.difusion.difusor.destroy'))->assertSessionHas('difusion');

        $this->assertModelMissing($difusor);
    }

    public function test_accounts_without_posts_reach_the_page_past_the_intake_wall(): void
    {
        $settings = app(IntakeSettings::class);
        $settings->enabled = true;
        $settings->graceDays = 2;
        $settings->save();

        $this->actingAs(User::factory()->create(['created_at' => now()->subDays(10)]))
            ->get(route('store.calcos.difusion'))
            ->assertOk();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'zone' => 'Villa Crespo',
            'city' => 'CABA',
            'province' => 'Ciudad Autónoma de Buenos Aires',
            'phone' => '11 1234 5678',
            'needs_calcos' => '0',
            ...$overrides,
        ];
    }
}
