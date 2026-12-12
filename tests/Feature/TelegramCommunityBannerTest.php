<?php

namespace Tests\Feature;

use App\Models\LostPet;
use App\Models\User;
use App\Settings\CommunitySettings;
use App\Utils\Enums\PostStatus;
use App\View\Components\TelegramCommunityBanner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(TelegramCommunityBanner::class)]
class TelegramCommunityBannerTest extends TestCase
{
    use RefreshDatabase;

    private const CTA = 'Activar avisos en Telegram';

    private const URL = 'https://t.me/+testInvite';

    private function setInviteUrl(string $url): void
    {
        $settings = app(CommunitySettings::class);
        $settings->telegramInviteUrl = $url;
        $settings->save();
    }

    private function userWithActivePost(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        LostPet::factory()->create([
            'user_id' => $user->id,
            'status' => PostStatus::ACTIVE->value,
        ]);

        return $user;
    }

    public function test_banner_shown_to_registered_user_with_active_post(): void
    {
        $this->setInviteUrl(self::URL);

        $this->actingAs($this->userWithActivePost())
            ->get(route('autogestion'))
            ->assertOk()
            ->assertSee(self::CTA)
            ->assertSee(self::URL)
            ->assertSee('avisos automáticos', false);
    }

    public function test_banner_teaser_shown_to_guest_without_exposing_invite_url(): void
    {
        $this->setInviteUrl(self::URL);

        $this->get(route('autogestion'))
            ->assertOk()
            ->assertSee('Registrate para acceder')
            ->assertSee('avisos automáticos', false)
            ->assertDontSee(self::CTA)
            ->assertDontSee(self::URL);
    }

    public function test_banner_hidden_for_guest_when_invite_url_is_empty(): void
    {
        $this->setInviteUrl('');

        $this->get(route('autogestion'))
            ->assertOk()
            ->assertDontSee('Registrate para acceder')
            ->assertDontSee(self::CTA);
    }

    public function test_banner_hidden_for_registered_user_without_pet_post(): void
    {
        $this->setInviteUrl(self::URL);

        $this->actingAs(User::factory()->create(['email_verified_at' => now()]))
            ->get(route('autogestion'))
            ->assertOk()
            ->assertDontSee(self::CTA);
    }

    public function test_banner_hidden_for_unverified_user_with_post(): void
    {
        $this->setInviteUrl(self::URL);

        $user = User::factory()->unverified()->create();
        LostPet::factory()->create([
            'user_id' => $user->id,
            'status' => PostStatus::ACTIVE->value,
        ]);

        $this->actingAs($user)
            ->get(route('autogestion'))
            ->assertOk()
            ->assertDontSee(self::CTA);
    }

    public function test_banner_hidden_when_invite_url_is_empty(): void
    {
        $this->setInviteUrl('');

        $this->actingAs($this->userWithActivePost())
            ->get(route('autogestion'))
            ->assertOk()
            ->assertDontSee(self::CTA);
    }

    public function test_banner_also_offers_the_whatsapp_group_when_configured(): void
    {
        $settings = app(CommunitySettings::class);
        $settings->telegramInviteUrl = self::URL;
        $settings->whatsappGroupUrl = 'https://chat.whatsapp.com/testGroup';
        $settings->save();

        $this->actingAs($this->userWithActivePost())
            ->get(route('autogestion'))
            ->assertOk()
            ->assertSee('Unirme al grupo de WhatsApp')
            ->assertSee('https://chat.whatsapp.com/testGroup')
            ->assertSee(self::CTA);
    }

    public function test_guest_teaser_never_exposes_the_whatsapp_group(): void
    {
        $settings = app(CommunitySettings::class);
        $settings->telegramInviteUrl = '';
        $settings->whatsappGroupUrl = 'https://chat.whatsapp.com/testGroup';
        $settings->save();

        $this->get(route('autogestion'))
            ->assertOk()
            ->assertSee('Registrate para acceder')
            ->assertDontSee('https://chat.whatsapp.com/testGroup');
    }
}
