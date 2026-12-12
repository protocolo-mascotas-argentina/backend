<?php

namespace Tests\Feature;

use App\Http\Controllers\PressController;
use App\Services\Press\PressArticle;
use App\Services\Press\PressCoverage;
use App\View\Components\PressPill;
use App\View\Components\PressPills;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PressController::class)]
#[CoversClass(PressCoverage::class)]
#[CoversClass(PressArticle::class)]
#[CoversClass(PressPill::class)]
#[CoversClass(PressPills::class)]
class PressControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-11-21 12:00:00');

        config()->set('press.utm', [
            'utm_source' => 'misionmascota',
            'utm_medium' => 'referral',
            'utm_campaign' => 'prensa',
        ]);

        config()->set('press.articles', [
            [
                'outlet' => 'Diario Viejo',
                'title' => 'Una nota vieja',
                'url' => 'https://viejo.example.com/nota',
                'published_at' => '2025-03-01',
                'thumbnail' => 'img/press/viejo.jpg',
                'featured' => true,
            ],
            [
                'outlet' => 'Canal Nuevo',
                'title' => 'Una nota nueva',
                'url' => 'https://nuevo.example.com/nota?ref=home',
                'published_at' => '2026-11-10',
                'thumbnail' => 'favicon-32x32.png',
                'featured' => true,
            ],
            [
                'outlet' => 'Radio Intermedia',
                'title' => 'Una nota intermedia',
                'url' => 'https://intermedia.example.com/nota',
                'published_at' => '2026-01-15',
                'thumbnail' => 'img/press/intermedia.jpg',
            ],
        ]);
    }

    public function test_press_page_lists_articles_newest_first(): void
    {
        $response = $this->get(route('press'));

        $response->assertOk();
        $response->assertSeeInOrder(['Una nota nueva', 'Una nota intermedia', 'Una nota vieja']);
        $response->assertSee(asset('favicon-32x32.png'), false);
        $response->assertSee('datetime="2026-11-10"', false);
    }

    public function test_thumbnail_missing_from_disk_renders_no_image(): void
    {
        $response = $this->get(route('press'));

        $response->assertOk();
        $response->assertSee('Una nota intermedia');
        $response->assertDontSee(asset('img/press/intermedia.jpg'), false);
        $response->assertDontSee(asset('img/press/viejo.jpg'), false);
    }

    public function test_press_links_carry_the_utm_referrer(): void
    {
        $response = $this->get(route('press'));

        $response->assertSee('https://viejo.example.com/nota?utm_source=misionmascota&amp;utm_medium=referral&amp;utm_campaign=prensa', false);
    }

    public function test_utm_is_merged_with_an_existing_query_string(): void
    {
        $article = app(PressCoverage::class)->articles()->first();

        $this->assertSame(
            'https://nuevo.example.com/nota?ref=home&utm_source=misionmascota&utm_medium=referral&utm_campaign=prensa',
            $article->link()
        );
    }

    public function test_press_page_handles_no_articles(): void
    {
        config()->set('press.articles', []);

        $response = $this->get(route('press'));

        $response->assertOk();
        $response->assertSee('Todavía no hay notas publicadas.');
    }

    public function test_podcast_without_thumbnail_renders_placeholder_and_listen_label(): void
    {
        config()->set('press.articles', [
            [
                'outlet' => 'Radio Podcast',
                'title' => 'Programa 1',
                'url' => 'https://podcast.example.com/ep/1',
                'published_at' => '2024-10-01',
                'kind' => 'podcast',
            ],
        ]);

        $response = $this->get(route('press'));

        $response->assertOk();
        $response->assertSee('🎧 Podcast', false);
        $response->assertSee('Escuchar');
        $response->assertDontSee('Leer nota');
        $response->assertDontSee('<img src="'.asset('img/press'), false);
    }

    public function test_video_renders_its_own_labels(): void
    {
        config()->set('press.articles', [
            [
                'outlet' => 'Radio Video',
                'title' => 'Entrevista en vivo',
                'url' => 'https://video.example.com/live/1',
                'published_at' => '2026-11-20',
                'kind' => 'video',
            ],
        ]);

        $response = $this->get(route('press'));

        $response->assertOk();
        $response->assertSee('🎬 Video', false);
        $response->assertSee('Ver video');
        $response->assertDontSee('Leer nota');
    }

    public function test_landing_pill_calls_featured_video_an_interview(): void
    {
        config()->set('press.articles', [
            [
                'outlet' => 'Radio Video',
                'title' => 'Entrevista en vivo',
                'url' => 'https://video.example.com/live/1',
                'published_at' => '2026-11-20',
                'kind' => 'video',
                'featured' => true,
            ],
        ]);

        $response = $this->get(route('autogestion'));

        $response->assertOk();
        $response->assertSee('Entrevista en', false);
        $response->assertDontSee('Nota en', false);
    }

    public function test_social_post_renders_its_own_labels(): void
    {
        config()->set('press.articles', [
            [
                'outlet' => 'Radio Podcast',
                'title' => 'Adelanto en redes',
                'url' => 'https://social.example.com/p/1',
                'published_at' => '2024-09-30',
                'kind' => 'social',
            ],
        ]);

        $response = $this->get(route('press'));

        $response->assertOk();
        $response->assertSee('📱 Redes', false);
        $response->assertSee('Ver publicación');
        $response->assertDontSee('Leer nota');
    }

    public function test_featured_is_the_newest_featured_article(): void
    {
        $this->assertSame('Canal Nuevo', app(PressCoverage::class)->featured()?->outlet);
    }

    public function test_landing_shows_pill_linking_to_featured_article(): void
    {
        $response = $this->get(route('autogestion'));

        $response->assertOk();
        $response->assertSee('Nota en', false);
        $response->assertSee('Canal Nuevo', false);
        $response->assertSee('https://nuevo.example.com/nota?ref=home&amp;utm_source=misionmascota', false);
    }

    public function test_landing_shows_a_pill_per_featured_article_newest_first(): void
    {
        config()->set('press.articles', [
            [
                'outlet' => 'Diario Anterior',
                'title' => 'Una nota anterior',
                'url' => 'https://anterior.example.com/nota',
                'published_at' => '2026-11-05',
                'featured' => true,
            ],
            [
                'outlet' => 'Canal Nuevo',
                'title' => 'Una nota nueva',
                'url' => 'https://nuevo.example.com/nota',
                'published_at' => '2026-11-10',
                'featured' => true,
            ],
            [
                'outlet' => 'Radio Intermedia',
                'title' => 'Una nota intermedia',
                'url' => 'https://intermedia.example.com/nota',
                'published_at' => '2026-11-12',
            ],
        ]);

        $response = $this->get(route('autogestion'));

        $response->assertOk();
        $response->assertSeeInOrder(['Canal Nuevo', 'Diario Anterior'], false);
        $response->assertDontSee('https://intermedia.example.com/nota', false);
    }

    public function test_landing_drops_featured_pills_twenty_days_after_publication(): void
    {
        $response = $this->get(route('autogestion'));

        $response->assertOk();
        $response->assertSee('https://nuevo.example.com/nota', false);
        $response->assertDontSee('https://viejo.example.com/nota', false);

        $this->travelTo('2026-11-29 23:59:00');
        $this->assertCount(1, app(PressCoverage::class)->featuredArticles(3));

        $this->travelTo('2026-11-30 00:00:00');
        $this->assertCount(0, app(PressCoverage::class)->featuredArticles(3));
        $this->get(route('autogestion'))->assertOk()->assertDontSee('https://nuevo.example.com/nota', false);
    }

    public function test_press_page_keeps_articles_past_the_pill_window(): void
    {
        $this->travelTo('2027-06-01');

        $response = $this->get(route('press'));

        $response->assertOk();
        $response->assertSee('Canal Nuevo', false);
        $response->assertSee('Diario Viejo', false);
    }

    public function test_landing_caps_featured_pills_at_three(): void
    {
        config()->set('press.articles', collect(range(1, 4))->map(fn (int $day): array => [
            'outlet' => "Medio {$day}",
            'title' => "Nota {$day}",
            'url' => "https://medio{$day}.example.com/nota",
            'published_at' => "2026-11-0{$day}",
            'featured' => true,
        ])->all());

        $response = $this->get(route('autogestion'));

        $response->assertOk();
        $response->assertSeeInOrder(['Medio 4', 'Medio 3', 'Medio 2'], false);
        $response->assertDontSee('https://medio1.example.com/nota', false);
    }

    public function test_autogestion_hero_shows_pill(): void
    {
        $response = $this->get(route('autogestion'));

        $response->assertOk();
        $response->assertSee('Nota en', false);
        $response->assertSee('Canal Nuevo', false);
    }

    public function test_landing_hides_pill_without_featured_article(): void
    {
        config()->set('press.articles', [
            [
                'outlet' => 'Radio Intermedia',
                'title' => 'Una nota intermedia',
                'url' => 'https://intermedia.example.com/nota',
                'published_at' => '2026-01-15',
                'thumbnail' => 'img/press/intermedia.jpg',
            ],
        ]);

        $response = $this->get(route('autogestion'));

        $response->assertOk();
        $response->assertDontSee('Nota en', false);
    }
}
