<?php

namespace Tests\Feature;

use App\Models\User;
use App\View\Components\Widgets\WhatsappChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

/**
 * The official WhatsApp channel is no longer available, so nobody is invited
 * to join it until it is switched back on.
 */
#[CoversClass(WhatsappChannel::class)]
class WhatsappChannelVisibilityTest extends TestCase
{
    use RefreshDatabase;

    private const CHANNEL_URL = 'https://whatsapp.com/channel/test-channel';

    protected function setUp(): void
    {
        parent::setUp();

        config(['biz.whatsapp_channel.url' => self::CHANNEL_URL]);
    }

    public function test_the_channel_is_switched_off_by_default(): void
    {
        $this->assertFalse((bool) config('biz.whatsapp_channel.enabled'));
    }

    public function test_the_widget_renders_nothing_while_the_channel_is_disabled(): void
    {
        config(['biz.whatsapp_channel.enabled' => false]);

        $this->blade('<x-widgets.whatsapp-channel heading="Canal de Encontrados y Avistados" />')
            ->assertDontSee(self::CHANNEL_URL, false)
            ->assertDontSee('Canal de Encontrados y Avistados');
    }

    public function test_the_widget_links_the_configured_channel_once_reactivated(): void
    {
        config(['biz.whatsapp_channel.enabled' => true]);

        $this->blade('<x-widgets.whatsapp-channel heading="Canal de Encontrados y Avistados" />')
            ->assertSee(self::CHANNEL_URL, false)
            ->assertSee('Canal de Encontrados y Avistados');
    }

    public function test_the_widget_stays_hidden_when_enabled_without_a_url(): void
    {
        config(['biz.whatsapp_channel.enabled' => true, 'biz.whatsapp_channel.url' => '']);

        $this->blade('<x-widgets.whatsapp-channel heading="Canal de Encontrados y Avistados" />')
            ->assertDontSee('Canal de Encontrados y Avistados');
    }

    public function test_how_it_works_hides_the_channel_while_disabled(): void
    {
        config(['biz.whatsapp_channel.enabled' => false]);

        $this->actingAs(User::factory()->create())
            ->get(route('how-it-works'))
            ->assertOk()
            ->assertDontSee(self::CHANNEL_URL, false)
            ->assertDontSee('nuestro canal de WhatsApp', false);
    }

    public function test_how_it_works_links_the_channel_once_reactivated(): void
    {
        config(['biz.whatsapp_channel.enabled' => true]);

        $this->actingAs(User::factory()->create())
            ->get(route('how-it-works'))
            ->assertOk()
            ->assertSee(self::CHANNEL_URL, false)
            ->assertSee('nuestro canal de WhatsApp', false);
    }

    public function test_the_home_page_does_not_invite_to_the_channel_while_disabled(): void
    {
        config(['biz.whatsapp_channel.enabled' => false]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee(self::CHANNEL_URL, false);
    }
}
