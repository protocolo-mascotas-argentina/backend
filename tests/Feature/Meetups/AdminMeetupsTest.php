<?php

namespace Tests\Feature\Meetups;

use App\Http\Controllers\Admin\AdminMeetupsController;
use App\Http\Requests\Admin\StoreMeetupRequest;
use App\Mail\MeetupCancelled;
use App\Mail\MeetupUpdated;
use App\Models\Meetup;
use App\Models\User;
use App\Services\Meetups\MeetupNotifier;
use App\Services\Sitemap\SitemapBuilder;
use App\Utils\Enums\MeetupAudience;
use App\Utils\Enums\MeetupModality;
use App\Utils\Enums\MeetupStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(AdminMeetupsController::class)]
#[CoversClass(StoreMeetupRequest::class)]
#[CoversClass(MeetupNotifier::class)]
class AdminMeetupsTest extends TestCase
{
    use RefreshDatabase;

    private function manager(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        Permission::findOrCreate('manage meetups');
        $user->givePermissionTo('manage meetups');

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Cómo usar el buscador',
            'summary' => 'Recorremos el buscador y los filtros.',
            'description' => 'Traé tus dudas.',
            'host_name' => 'Equipo MM',
            'date' => now()->addWeek()->format('Y-m-d'),
            'time' => '19:00',
            'duration_minutes' => 90,
            'modality' => 'in_person',
            'venue_name' => 'Biblioteca Popular',
            'address' => 'San Martín 500',
            'city' => 'Córdoba',
            'province' => 'Córdoba',
            'maps_url' => '',
            'virtual_url' => '',
            'whatsapp_url' => 'https://chat.whatsapp.com/AbCdEf123456',
            'capacity' => '',
            'audiences' => ['rescuers', 'transit'],
            'status' => 'published',
        ], $overrides);
    }

    public function test_users_without_permission_cannot_manage_charlas(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $meetup = Meetup::factory()->published()->create();

        $this->actingAs($user)->get(route('admin.meetups.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.meetups.create'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.meetups.store'), $this->payload())->assertForbidden();
        $this->actingAs($user)->get(route('admin.meetups.attendees', $meetup))->assertForbidden();
        $this->actingAs($user)->post(route('admin.meetups.cancel', $meetup))->assertForbidden();

        $this->assertSame(1, Meetup::count());
    }

    public function test_manager_sees_the_admin_screens(): void
    {
        $manager = $this->manager();
        $meetup = Meetup::factory()->published()->create(['title' => 'Charla visible']);

        $this->actingAs($manager)->get(route('admin.meetups.index'))->assertOk()->assertSee('Charla visible');
        $this->actingAs($manager)->get(route('admin.meetups.create'))->assertOk();
        $this->actingAs($manager)->get(route('admin.meetups.edit', $meetup))->assertOk()->assertSee('Cancelar charla');
        $this->actingAs($manager)->get(route('admin.dashboard'))->assertSee(route('admin.meetups.index'), false);
    }

    public function test_manager_finds_the_create_shortcut_on_the_public_listing(): void
    {
        $this->actingAs($this->manager())->get(route('meetups.index'))
            ->assertOk()
            ->assertSee(route('admin.meetups.create'), false)
            ->assertSee(route('admin.meetups.index'), false);
    }

    public function test_the_create_shortcut_is_hidden_from_everyone_else(): void
    {
        $this->get(route('meetups.index'))->assertOk()->assertDontSee(route('admin.meetups.create'), false);

        $user = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($user)->get(route('meetups.index'))->assertOk()->assertDontSee(route('admin.meetups.create'), false);
    }

    public function test_admin_nav_links_to_charlas_for_managers_only(): void
    {
        Permission::findOrCreate('system');
        $manager = $this->manager();
        $manager->givePermissionTo('system');
        $this->actingAs($manager);
        $this->assertStringContainsString(route('admin.meetups.index'), view('admin._nav')->render());

        $operator = User::factory()->create(['email_verified_at' => now()]);
        $operator->givePermissionTo('system');
        $this->actingAs($operator);
        $this->assertStringNotContainsString(route('admin.meetups.index'), view('admin._nav')->render());
    }

    public function test_manager_creates_a_published_charla(): void
    {
        $manager = $this->manager();

        $this->actingAs($manager)
            ->post(route('admin.meetups.store'), $this->payload())
            ->assertRedirect(route('admin.meetups.index'));

        $meetup = Meetup::sole();
        $this->assertSame('como-usar-el-buscador', $meetup->slug);
        $this->assertSame(MeetupStatus::Published, $meetup->status);
        $this->assertNotNull($meetup->published_at);
        $this->assertSame(MeetupModality::InPerson, $meetup->modality);
        $this->assertSame('19:00', $meetup->starts_at->format('H:i'));
        $this->assertSame('20:30', $meetup->ends_at->format('H:i'));
        $this->assertSame(['rescuers', 'transit'], $meetup->audienceValues());
        $this->assertNull($meetup->capacity);
        $this->assertTrue($meetup->creator->is($manager));
    }

    public function test_a_draft_is_saved_without_publishing(): void
    {
        $this->actingAs($this->manager())->post(route('admin.meetups.store'), $this->payload(['status' => 'draft']));

        $meetup = Meetup::sole();
        $this->assertTrue($meetup->isDraft());
        $this->assertNull($meetup->published_at);
    }

    public function test_virtual_charla_drops_venue_fields_and_needs_no_address(): void
    {
        $this->actingAs($this->manager())->post(route('admin.meetups.store'), $this->payload([
            'modality' => 'virtual',
            'address' => '',
            'city' => '',
            'province' => '',
            'venue_name' => 'Ignorado',
            'virtual_url' => 'https://meet.google.com/abc-defg-hij',
        ]))->assertSessionHasNoErrors();

        $meetup = Meetup::sole();
        $this->assertNull($meetup->venue_name);
        $this->assertNull($meetup->city);
        $this->assertSame('https://meet.google.com/abc-defg-hij', $meetup->virtual_url);
    }

    public function test_in_person_charla_drops_the_call_link(): void
    {
        $this->actingAs($this->manager())->post(route('admin.meetups.store'), $this->payload([
            'virtual_url' => 'https://meet.google.com/abc-defg-hij',
        ]));

        $this->assertNull(Meetup::sole()->virtual_url);
    }

    public function test_validation_rejects_bad_input(): void
    {
        $this->actingAs($this->manager())
            ->post(route('admin.meetups.store'), $this->payload([
                'title' => '',
                'whatsapp_url' => 'https://example.com/grupo',
                'address' => '',
                'province' => 'Narnia',
                'duration_minutes' => 5,
                'capacity' => 0,
                'audiences' => ['aliens'],
                'status' => 'cancelled',
            ]))
            ->assertSessionHasErrors(['title', 'whatsapp_url', 'address', 'province', 'duration_minutes', 'capacity', 'audiences.0', 'status']);

        $this->assertSame(0, Meetup::count());
    }

    public function test_cover_image_is_stored_and_can_be_removed(): void
    {
        Storage::fake('public');
        $manager = $this->manager();

        $this->actingAs($manager)->post(route('admin.meetups.store'), $this->payload([
            'cover' => UploadedFile::fake()->image('portada.jpg', 1200, 630),
        ]));

        $meetup = Meetup::sole();
        $this->assertNotNull($meetup->coverUrl());

        $this->actingAs($manager)->put(route('admin.meetups.update', $meetup), $this->payload(['remove_cover' => '1']));

        $this->assertNull($meetup->fresh()->coverUrl());
    }

    public function test_duplicate_prefills_everything_but_the_date(): void
    {
        $source = Meetup::factory()->published()->create(['title' => 'Charla original', 'whatsapp_url' => 'https://chat.whatsapp.com/Original']);

        $response = $this->actingAs($this->manager())->get(route('admin.meetups.create', ['duplicar' => $source->slug]));

        $response->assertOk();
        $response->assertSee('Copiamos los datos de «Charla original»', false);
        $response->assertSee('value="Charla original"', false);
        $response->assertSee('https://chat.whatsapp.com/Original', false);
        $response->assertDontSee('value="'.$source->starts_at->format('Y-m-d').'"', false);
        $this->assertSame(1, Meetup::count());
    }

    public function test_duplicated_title_gets_a_unique_slug(): void
    {
        $manager = $this->manager();

        $this->actingAs($manager)->post(route('admin.meetups.store'), $this->payload());
        $this->actingAs($manager)->post(route('admin.meetups.store'), $this->payload());

        $this->assertSame(['como-usar-el-buscador', 'como-usar-el-buscador-2'], Meetup::orderBy('id')->pluck('slug')->all());
    }

    public function test_changing_logistics_emails_the_attendees(): void
    {
        Mail::fake();
        $meetup = Meetup::factory()->published()->create($this->modelAttributes());
        $attendees = User::factory()->count(2)->create();
        $meetup->attendees()->attach($attendees);

        $this->actingAs($this->manager())
            ->put(route('admin.meetups.update', $meetup), $this->payload(['time' => '20:00', 'address' => 'Otra calle 1']))
            ->assertSessionHas('success', 'Charla actualizada. Avisamos los cambios por email a las personas anotadas.');

        Mail::assertSentCount(2);
        Mail::assertSent(MeetupUpdated::class, fn (MeetupUpdated $mail): bool => $mail->hasTo($attendees[0]->email)
            && $mail->changedFields === ['starts_at', 'address']
            && str_contains($mail->render(), 'fecha y horario, lugar'));
    }

    public function test_cosmetic_edits_do_not_email_anyone(): void
    {
        Mail::fake();
        $meetup = Meetup::factory()->published()->create($this->modelAttributes());
        $meetup->attendees()->attach(User::factory()->create());

        $this->actingAs($this->manager())->put(route('admin.meetups.update', $meetup), $this->payload([
            'title' => 'Nuevo título',
            'description' => 'Otra descripción',
            'audiences' => ['general'],
        ]))->assertSessionHas('success', 'Charla actualizada.');

        Mail::assertNothingSent();
        $this->assertSame('Nuevo título', $meetup->fresh()->title);
        $this->assertSame([MeetupAudience::General], $meetup->fresh()->audiences->all());
    }

    public function test_publishing_a_draft_does_not_email_anyone(): void
    {
        Mail::fake();
        $meetup = Meetup::factory()->create($this->modelAttributes());
        $meetup->attendees()->attach(User::factory()->create());

        $this->actingAs($this->manager())->put(route('admin.meetups.update', $meetup), $this->payload(['time' => '21:00']));

        Mail::assertNothingSent();
        $this->assertTrue($meetup->fresh()->isPublished());
        $this->assertNotNull($meetup->fresh()->published_at);
    }

    public function test_lowering_capacity_below_attendees_keeps_them_and_warns(): void
    {
        $meetup = Meetup::factory()->published()->create($this->modelAttributes());
        $meetup->attendees()->attach(User::factory()->count(3)->create());

        $this->actingAs($this->manager())
            ->put(route('admin.meetups.update', $meetup), $this->payload(['capacity' => 2]))
            ->assertSessionHas('warning');

        $this->assertSame(3, $meetup->attendees()->count());
        $this->assertTrue($meetup->fresh()->isFull());
    }

    public function test_cancelling_keeps_the_charla_visible_and_emails_attendees(): void
    {
        Mail::fake();
        $meetup = Meetup::factory()->published()->create();
        $attendee = User::factory()->create();
        $meetup->attendees()->attach($attendee);

        $this->actingAs($this->manager())
            ->post(route('admin.meetups.cancel', $meetup), ['cancellation_reason' => 'Se suspende por lluvia'])
            ->assertRedirect(route('admin.meetups.index'));

        $meetup->refresh();
        $this->assertTrue($meetup->isCancelled());
        $this->assertNotNull($meetup->cancelled_at);
        $this->assertSame('Se suspende por lluvia', $meetup->cancellation_reason);
        Mail::assertSent(MeetupCancelled::class, fn (MeetupCancelled $mail): bool => $mail->hasTo($attendee->email)
            && str_contains($mail->render(), 'Se suspende por lluvia'));

        $this->get(route('meetups.index'))->assertSee($meetup->title)->assertSee('Cancelada');
    }

    public function test_only_published_charlas_can_be_cancelled(): void
    {
        $draft = Meetup::factory()->create();

        $this->actingAs($this->manager())->post(route('admin.meetups.cancel', $draft))->assertSessionHas('error');

        $this->assertTrue($draft->fresh()->isDraft());
    }

    public function test_editing_a_cancelled_charla_keeps_it_cancelled(): void
    {
        $meetup = Meetup::factory()->cancelled()->create($this->modelAttributes());

        $this->actingAs($this->manager())->put(route('admin.meetups.update', $meetup), $this->payload(['title' => 'Corregido']));

        $this->assertTrue($meetup->fresh()->isCancelled());
        $this->assertSame('Corregido', $meetup->fresh()->title);
    }

    public function test_charlas_with_attendees_cannot_be_deleted(): void
    {
        $manager = $this->manager();
        $withPeople = Meetup::factory()->published()->create();
        $withPeople->attendees()->attach(User::factory()->create());
        $empty = Meetup::factory()->published()->create();
        $draft = Meetup::factory()->create();

        $this->actingAs($manager)->delete(route('admin.meetups.destroy', $withPeople))->assertSessionHas('error');
        $this->actingAs($manager)->delete(route('admin.meetups.destroy', $empty))->assertRedirect(route('admin.meetups.index'));
        $this->actingAs($manager)->delete(route('admin.meetups.destroy', $draft))->assertRedirect(route('admin.meetups.index'));

        $this->assertNotSoftDeleted($withPeople);
        $this->assertSoftDeleted($empty);
        $this->assertSoftDeleted($draft);
    }

    public function test_attendee_list_and_csv_export(): void
    {
        $meetup = Meetup::factory()->published()->create();
        $ana = User::factory()->create(['name' => 'Ana Rescatista', 'email' => 'ana@example.com']);
        $beto = User::factory()->create(['name' => 'Beto Tránsito']);
        $this->travelTo(now()->subDay(), fn () => $meetup->attendees()->attach($beto));
        $meetup->attendees()->attach($ana);

        $this->actingAs($this->manager())
            ->get(route('admin.meetups.attendees', $meetup))
            ->assertOk()
            ->assertSeeInOrder(['Beto Tránsito', 'Ana Rescatista'])
            ->assertSee('ana@example.com');

        $csv = $this->actingAs($this->manager())->get(route('admin.meetups.attendees.export', $meetup));

        $csv->assertOk();
        $csv->assertDownload('charla-'.$meetup->slug.'-anotados.csv');
        $this->assertStringContainsString('"Ana Rescatista",ana@example.com', $csv->streamedContent());
    }

    public function test_sitemap_lists_charlas_but_not_drafts(): void
    {
        $listed = Meetup::factory()->published()->create();
        $draft = Meetup::factory()->create();

        $xml = app(SitemapBuilder::class)->build()->render();

        $this->assertStringContainsString(route('meetups.show', $listed), $xml);
        $this->assertStringNotContainsString(route('meetups.show', $draft), $xml);
        $this->assertStringContainsString(route('meetups.index'), $xml);
    }

    /**
     * Model attributes matching {@see payload()}, so an update only changes what a test overrides.
     *
     * @return array<string, mixed>
     */
    private function modelAttributes(): array
    {
        return [
            'title' => 'Cómo usar el buscador',
            'summary' => 'Recorremos el buscador y los filtros.',
            'description' => 'Traé tus dudas.',
            'host_name' => 'Equipo MM',
            'starts_at' => now()->addWeek()->setTime(19, 0),
            'duration_minutes' => 90,
            'modality' => MeetupModality::InPerson,
            'venue_name' => 'Biblioteca Popular',
            'address' => 'San Martín 500',
            'city' => 'Córdoba',
            'province' => 'Córdoba',
            'maps_url' => null,
            'virtual_url' => null,
            'whatsapp_url' => 'https://chat.whatsapp.com/AbCdEf123456',
            'capacity' => null,
            'audiences' => [MeetupAudience::Rescuers, MeetupAudience::Transit],
        ];
    }
}
