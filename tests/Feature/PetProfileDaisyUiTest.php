<?php

namespace Tests\Feature;

use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversNothing;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversNothing]
class PetProfileDaisyUiTest extends TestCase
{
    use DatabaseTransactions;

    private function makeLostPet(?int $userId = null): Pet
    {
        $pet = Pet::factory()->create(['name' => 'Toby']);
        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->addDays(10),
            'user_id' => $userId ?? User::factory()->create()->id,
        ]);

        return $pet;
    }

    public function test_profile_cards_use_daisyui_and_theme_tokens(): void
    {
        $response = $this->get(route('pet.profile', $this->makeLostPet()));

        $response->assertOk();
        $response->assertSee('dui-card border border-base-300 bg-base-100', false);
        $response->assertSee('bg-base-200 text-base-content', false);
        $response->assertSee('text-base-content/60', false);
    }

    public function test_section_nav_wraps_instead_of_scrolling_sideways(): void
    {
        $response = $this->get(route('pet.profile', $this->makeLostPet()));

        $response->assertOk();
        $response->assertSee('dui-tabs dui-tabs-boxed dui-tabs-sm flex flex-wrap', false);
        $response->assertDontSee('overflow-x-auto no-scrollbar', false);
    }

    public function test_profile_splits_into_two_columns_on_large_screens(): void
    {
        $response = $this->get(route('pet.profile', $this->makeLostPet()));

        $response->assertOk();
        $response->assertSee('lg:grid-cols-[minmax(0,1fr)_20rem]', false);
        $response->assertSee('post-rail flex min-w-0 flex-col gap-4 lg:sticky', false);
    }

    public function test_primary_calls_to_action_are_daisyui_buttons(): void
    {
        $response = $this->get(route('pet.profile', $this->makeLostPet()));

        $response->assertOk();
        $response->assertSee('dui-btn dui-btn-block', false);
        $response->assertSee('dui-badge', false);
    }

    public function test_owner_tools_render_daisyui_buttons(): void
    {
        $owner = User::factory()->create();
        $pet = $this->makeLostPet($owner->id);

        $response = $this->actingAs($owner)->get(route('pet.profile', $pet));

        $response->assertOk();
        $response->assertSee('Gestioná tu publicación');
        $response->assertSee('dui-btn', false);
    }

    public function test_every_rendered_section_is_reachable_from_the_index(): void
    {
        $response = $this->get(route('pet.profile', $this->makeLostPet()));

        $response->assertOk();

        foreach ($this->sectionsWithoutNavLabel($response->getContent()) as $section) {
            $this->fail("Rendered <section> is missing a data-nav label: {$section}");
        }
    }

    public function test_owner_only_sections_are_reachable_from_the_index(): void
    {
        $owner = User::factory()->create();
        $pet = $this->makeLostPet($owner->id);

        $response = $this->actingAs($owner)->get(route('pet.profile', $pet));

        $response->assertOk();
        $response->assertSee('data-nav="Gestionar"', false);
        $response->assertSee('id="gestionar"', false);

        foreach ($this->sectionsWithoutNavLabel($response->getContent()) as $section) {
            $this->fail("Rendered <section> is missing a data-nav label: {$section}");
        }
    }

    public function test_staff_only_sections_are_reachable_from_the_index(): void
    {
        Permission::findOrCreate('manage posts');
        Permission::findOrCreate('generate post seo');

        $staff = User::factory()->create();
        $staff->givePermissionTo(['manage posts', 'generate post seo']);

        $pet = $this->makeLostPet($staff->id);
        $pet->lostPet->update([
            'seo_title' => 'Perro perdido en Palermo',
            'seo_description' => 'Buscamos a este perro en Palermo.',
            'seo_body' => "Descripción\nUn perro.",
            'seo_generated_at' => now(),
        ]);

        $response = $this->actingAs($staff)->get(route('pet.profile', $pet));

        $response->assertOk();
        $response->assertSee('data-nav="SEO"', false);
        $response->assertSee('data-nav="Descripción"', false);

        foreach ($this->sectionsWithoutNavLabel($response->getContent()) as $section) {
            $this->fail("Rendered <section> is missing a data-nav label: {$section}");
        }
    }

    /**
     * Opening <section> tags in the post feed that carry no data-nav label.
     *
     * @return list<string>
     */
    private function sectionsWithoutNavLabel(string $html): array
    {
        $feed = strstr($html, '<div class="post-feed');

        if ($feed === false) {
            $this->fail('The post feed wrapper was not rendered.');
        }

        preg_match_all('/<section\b[^>]*>/i', $feed, $matches);

        $this->assertGreaterThan(5, count($matches[0]), 'The feed rendered suspiciously few sections.');

        return array_values(array_filter(
            $matches[0],
            fn (string $tag): bool => ! str_contains($tag, 'data-nav='),
        ));
    }
}
