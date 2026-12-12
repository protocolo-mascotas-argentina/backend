<?php

namespace Tests\Feature;

use App\Events\FoundPostActivated;
use App\Events\LostPostActivated;
use App\Listeners\SendFoundPetOnboardingEmail;
use App\Listeners\SendLostPetOnboardingEmail;
use App\Mail\FoundPetOnboardingEmail;
use App\Mail\LostPetOnboardingEmail;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\User;
use App\Settings\CommunitySettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(SendLostPetOnboardingEmail::class)]
#[CoversClass(SendFoundPetOnboardingEmail::class)]
#[CoversClass(LostPetOnboardingEmail::class)]
#[CoversClass(FoundPetOnboardingEmail::class)]
class PetOnboardingEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_lost_pet_onboarding_email_is_sent_to_the_owner(): void
    {
        Mail::fake();

        $user = User::factory()->create(['email' => 'owner@example.com']);
        $post = LostPet::factory()->create([
            'user_id' => $user->id,
            'onboarding_sent_at' => null,
        ]);

        (new SendLostPetOnboardingEmail)->handle(new LostPostActivated($post));

        Mail::assertSent(LostPetOnboardingEmail::class, function (LostPetOnboardingEmail $mail) {
            return $mail->hasTo('owner@example.com');
        });

        $this->assertNotNull($post->fresh()->onboarding_sent_at);
    }

    public function test_lost_pet_onboarding_email_is_not_sent_twice(): void
    {
        Mail::fake();

        $post = LostPet::factory()->create([
            'onboarding_sent_at' => now(),
        ]);

        (new SendLostPetOnboardingEmail)->handle(new LostPostActivated($post));

        Mail::assertNothingSent();
    }

    public function test_found_pet_onboarding_email_is_sent_to_the_finder(): void
    {
        Mail::fake();

        $user = User::factory()->create(['email' => 'finder@example.com']);
        $post = FoundPet::factory()->create([
            'user_id' => $user->id,
            'onboarding_sent_at' => null,
        ]);

        (new SendFoundPetOnboardingEmail)->handle(new FoundPostActivated($post));

        Mail::assertSent(FoundPetOnboardingEmail::class, function (FoundPetOnboardingEmail $mail) {
            return $mail->hasTo('finder@example.com');
        });

        $this->assertNotNull($post->fresh()->onboarding_sent_at);
    }

    public function test_found_pet_onboarding_email_is_not_sent_twice(): void
    {
        Mail::fake();

        $post = FoundPet::factory()->create([
            'onboarding_sent_at' => now(),
        ]);

        (new SendFoundPetOnboardingEmail)->handle(new FoundPostActivated($post));

        Mail::assertNothingSent();
    }

    public function test_lost_pet_onboarding_email_renders_all_step_titles(): void
    {
        $settings = app(CommunitySettings::class);
        $settings->telegramInviteUrl = 'https://t.me/+lostInvite';
        $settings->whatsappGroupUrl = 'https://chat.whatsapp.com/lostGroup';
        $settings->save();

        $post = LostPet::factory()->make(['pet_name' => 'Rocky', 'petable_id' => 4821]);

        $html = (new LostPetOnboardingEmail($post, 'Laura', 'https://example.com/ficha'))->render();

        $this->assertStringContainsString('MMN4821', $html);
        $this->assertStringContainsString('Rocky', $html);
        $this->assertStringNotContainsString('extras', $html); // publishing is free: no paid extras to offer
        $this->assertStringContainsString('background-color:#df3328;color:#ffffff', $html);
        $this->assertStringContainsString(route('poster-studio.index'), $html);
        $this->assertStringContainsString(route('search-walks.index'), $html);
        $this->assertStringContainsString('leé todo este correo con atención', $html);
        $this->assertStringContainsString('https://t.me/+lostInvite', $html);
        $this->assertStringContainsString('https://chat.whatsapp.com/lostGroup', $html);

        $expectedTitles = [
            'Agendá nuestros contactos oficiales',
            'Protegé tu seguridad',
            'Sumate a nuestra comunidad: buscamos en equipo',
            'Mantené tu publicación vigente',
            'Ampliá la difusión en redes y grupos zonales',
            'Imprimí y repartí carteles',
            'Sumate a las caminatas solidarias',
            'Revisá la ficha de tu caso',
            'Avisanos cuando tengas novedades',
        ];

        foreach ($expectedTitles as $title) {
            $this->assertStringContainsString($title, $html);
        }

        $this->assertStringContainsString('Importante: cómo podemos ayudarte', $html);
        $this->assertStringContainsString('complementa, pero no reemplaza', $html);
    }

    public function test_lost_pet_onboarding_subject_names_the_pet(): void
    {
        $post = LostPet::factory()->make(['pet_name' => 'Rocky']);

        (new LostPetOnboardingEmail($post, 'Laura', 'https://example.com/ficha'))
            ->assertHasSubject('Tu publicación para buscar a Rocky ya está activa');
    }

    public function test_lost_pet_onboarding_subject_falls_back_when_the_pet_has_no_name(): void
    {
        $post = LostPet::factory()->make(['pet_name' => '  ']);

        (new LostPetOnboardingEmail($post, 'Laura', 'https://example.com/ficha'))
            ->assertHasSubject('Tu publicación para buscar a tu mascota ya está activa');
    }

    public function test_found_pet_onboarding_email_renders_all_step_titles(): void
    {
        $settings = app(CommunitySettings::class);
        $settings->telegramInviteUrl = 'https://t.me/+foundInvite';
        $settings->whatsappGroupUrl = 'https://chat.whatsapp.com/foundGroup';
        $settings->save();

        $post = FoundPet::factory()->make(['pet_name' => 'Luna', 'petable_id' => 5507]);

        $html = (new FoundPetOnboardingEmail($post, 'Laura', 'https://example.com/ficha'))->render();

        $this->assertStringContainsString('MMN5507', $html);
        $this->assertStringContainsString('background-color:#16a34a;color:#ffffff', $html);
        $this->assertStringNotContainsString('#df3328', $html);
        $this->assertStringNotContainsString('extras', $html);
        $this->assertStringContainsString(route('poster-studio.index'), $html);
        $this->assertStringContainsString(route('search-walks.index'), $html);
        $this->assertStringContainsString('leé todo este correo con atención', $html);
        $this->assertStringContainsString('https://t.me/+foundInvite', $html);
        $this->assertStringContainsString('https://chat.whatsapp.com/foundGroup', $html);

        $expectedTitles = [
            'Agendá nuestros contactos oficiales',
            'Ayudanos a darle tiempo a su familia',
            'Protegé tu seguridad',
            'Sumate a nuestra comunidad: buscamos en equipo',
            'Mantené tu publicación vigente',
            'Ampliá la difusión en redes y grupos zonales',
            'Imprimí y repartí carteles',
            'Sumate a las caminatas solidarias',
            'Revisá la ficha del caso',
            'Verificá a la familia antes de entregarla',
            'Avisanos ante cualquier cambio',
        ];

        foreach ($expectedTitles as $title) {
            $this->assertStringContainsString($title, $html);
        }

        $this->assertStringContainsString('Importante: cómo podemos ayudarte', $html);
        $this->assertStringContainsString('complementa, pero no reemplaza', $html);
    }
}
