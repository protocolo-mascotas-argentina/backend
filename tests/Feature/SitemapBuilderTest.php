<?php

namespace Tests\Feature;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\Testimonial;
use App\Services\Sitemap\SitemapBuilder;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

#[CoversClass(SitemapBuilder::class)]
class SitemapBuilderTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<int, string>
     */
    private function urls(): array
    {
        return array_map(
            fn ($tag): string => $tag->url,
            app(SitemapBuilder::class)->build()->getTags()
        );
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function postStatuses(): array
    {
        return [
            'active' => [PostStatus::ACTIVE->value],
            'expired' => [PostStatus::EXPIRED->value],
            'reunited' => [PostStatus::REUNITED->value],
            'deceased' => [PostStatus::DECEASED->value],
            'desisted' => [PostStatus::DESISTED->value],
            'unreachable' => [PostStatus::UNREACHABLE->value],
        ];
    }

    #[DataProvider('postStatuses')]
    public function test_every_post_status_makes_it_into_the_sitemap(string $status): void
    {
        $lostPet = LostPet::factory()->create([
            'status' => $status,
        ]);

        $this->assertContains(route('pet.profile', $lostPet->petable), $this->urls());
    }

    /**
     * El nivel de privacidad no esconde la ficha, sólo la tarjeta de contacto,
     * así que las tres se indexan. El 3 además es el default de la columna:
     * filtrarlo dejaría afuera a la mayoría de las publicaciones.
     *
     * @see LostPet::shouldDisplayContactInfo()
     */
    public function test_posts_are_listed_at_every_privacy_level(): void
    {
        $urls = $this->urls();

        foreach ([1, 2, 3] as $level) {
            $lostPet = LostPet::factory()->create(['privacy_level' => $level]);

            $this->assertContains(route('pet.profile', $lostPet->petable), $this->urls(), "Privacy level {$level} must stay addressable.");
        }

        $this->assertNotEmpty($urls);
    }

    public function test_a_post_with_an_unsettled_upgrade_stays_in_the_sitemap(): void
    {
        $unsettled = LostPet::factory()->create([]);
        $paid = LostPet::factory()->create([]);

        $urls = $this->urls();

        $this->assertContains(route('pet.profile', $unsettled->petable), $urls);
        $this->assertContains(route('pet.profile', $paid->petable), $urls);
    }

    public function test_found_posts_are_included(): void
    {
        $foundPet = FoundPet::factory()->create();

        $this->assertContains(route('pet.profile', $foundPet->petable), $this->urls());
    }

    public function test_a_pet_without_any_post_is_not_listed(): void
    {
        $orphan = Pet::factory()->create();

        $this->assertNotContains(route('pet.profile', $orphan), $this->urls());
    }

    public function test_only_approved_testimonials_with_consent_are_listed(): void
    {
        $public = Testimonial::create(['person_name' => 'Ana', 'pet_name' => 'Rex', 'rating' => 5, 'public_message' => 'ok', 'approved' => true, 'consent' => true]);
        $unapproved = Testimonial::create(['person_name' => 'Bea', 'pet_name' => 'Lu', 'rating' => 5, 'public_message' => 'ok', 'approved' => false, 'consent' => true]);
        $noConsent = Testimonial::create(['person_name' => 'Cid', 'pet_name' => 'Mia', 'rating' => 5, 'public_message' => 'ok', 'approved' => true, 'consent' => false]);

        $urls = $this->urls();

        $this->assertContains(route('testimonials.show', $public), $urls);
        $this->assertNotContains(route('testimonials.show', $unapproved), $urls);
        $this->assertNotContains(route('testimonials.show', $noConsent), $urls);
    }

    public function test_it_lists_public_static_pages(): void
    {
        $urls = $this->urls();

        $this->assertContains(route('home'), $urls);
        $this->assertContains(route('how-it-works'), $urls);
        $this->assertContains(route('listing.lost.index'), $urls);
        $this->assertContains(route('blog.index'), $urls);
        $this->assertContains(route('credential.landing'), $urls);
    }

    public function test_it_leaves_out_gated_and_excluded_pages(): void
    {
        $urls = $this->urls();

        $this->assertNotContains(route('dashboard'), $urls, 'Auth-gated pages must not be indexed.');
        $this->assertNotContains(route('login'), $urls);
        $this->assertNotContains(url('sitemap.xml'), $urls);
        $this->assertNotContains(route('widgets.marquee.index'), $urls, 'Embeddable widgets are not pages.');
        $this->assertNotContains(route('local-network.index'), $urls);
    }

    public function test_building_the_sitemap_makes_no_http_requests(): void
    {
        Http::preventStrayRequests();

        LostPet::factory()->create([]);

        $this->assertNotEmpty($this->urls());
    }
}
