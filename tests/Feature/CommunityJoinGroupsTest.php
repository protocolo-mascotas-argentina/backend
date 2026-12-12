<?php

namespace Tests\Feature;

use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Settings\CommunitySettings;
use App\Utils\Enums\FormType;
use App\Utils\Enums\PostStatus;
use App\View\Components\Community\JoinGroups;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(JoinGroups::class)]
class CommunityJoinGroupsTest extends TestCase
{
    use RefreshDatabase;

    private const WHATSAPP_URL = 'https://chat.whatsapp.com/testGroup';

    private const TELEGRAM_URL = 'https://t.me/+testInvite';

    private const WHATSAPP_CTA = 'Unirme al grupo de WhatsApp';

    private const TELEGRAM_CTA = 'Unirme a la comunidad de Telegram';

    private function setInvites(string $whatsapp = self::WHATSAPP_URL, string $telegram = self::TELEGRAM_URL): void
    {
        $settings = app(CommunitySettings::class);
        $settings->whatsappGroupUrl = $whatsapp;
        $settings->telegramInviteUrl = $telegram;
        $settings->save();
    }

    private function submission(FormType $type, string $petName = 'Rocky'): FormSubmission
    {
        return FormSubmission::factory()->create([
            'type' => $type->value,
            'payload' => json_encode(['pet_name' => $petName]),
        ]);
    }

    /**
     * @param  class-string<LostPet|FoundPet>  $postClass
     */
    private function petWithPost(string $postClass, User $owner, string $status = PostStatus::ACTIVE->value): Pet
    {
        $pet = Pet::factory()->create(['name' => 'Rocky']);
        $paidLostPost = $postClass === LostPet::class ? [] : [];

        $postClass::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => $owner->id,
            'status' => $status,
            'expires_at' => now()->addDays(10),
            ...$paidLostPost,
        ]);

        return $pet;
    }

    public function test_lost_submission_invites_the_family_to_both_groups(): void
    {
        $this->setInvites();

        $this->get(route('submissions.complete', ['token' => $this->submission(FormType::LOST_DOG)->event_id]))
            ->assertOk()
            ->assertSee('Buscá a Rocky junto a la comunidad')
            ->assertSee(self::WHATSAPP_CTA)
            ->assertSee(self::WHATSAPP_URL)
            ->assertSee(self::TELEGRAM_CTA)
            ->assertSee(self::TELEGRAM_URL);
    }

    public function test_found_submission_invites_with_found_copy(): void
    {
        $this->setInvites();

        $this->get(route('submissions.complete', ['token' => $this->submission(FormType::FOUND_CAT, 'Luna')->event_id]))
            ->assertOk()
            ->assertSee('Ayudanos a que Luna vuelva a casa')
            ->assertSee(self::WHATSAPP_URL)
            ->assertSee(self::TELEGRAM_URL);
    }

    public function test_submission_without_pet_name_uses_a_generic_title(): void
    {
        $this->setInvites();

        $this->get(route('submissions.complete', ['token' => $this->submission(FormType::FOUND_DOG, '')->event_id]))
            ->assertOk()
            ->assertSee('Ayudanos a que esta mascota vuelva a casa');
    }

    public function test_seen_submission_does_not_expose_the_invites(): void
    {
        $this->setInvites();

        $this->get(route('submissions.complete', ['token' => $this->submission(FormType::SEEN_DOG)->event_id]))
            ->assertOk()
            ->assertDontSee(self::WHATSAPP_URL)
            ->assertDontSee(self::TELEGRAM_URL);
    }

    public function test_only_the_configured_group_is_offered(): void
    {
        $this->setInvites(telegram: '');

        $this->get(route('submissions.complete', ['token' => $this->submission(FormType::LOST_CAT)->event_id]))
            ->assertOk()
            ->assertSee(self::WHATSAPP_CTA)
            ->assertDontSee(self::TELEGRAM_CTA);
    }

    public function test_nothing_is_shown_when_no_group_is_configured(): void
    {
        $this->setInvites('', '');

        $this->get(route('submissions.complete', ['token' => $this->submission(FormType::LOST_DOG)->event_id]))
            ->assertOk()
            ->assertDontSee(self::WHATSAPP_CTA)
            ->assertDontSee(self::TELEGRAM_CTA);
    }

    public function test_owner_of_an_active_lost_post_is_invited_from_the_post(): void
    {
        $this->setInvites();
        $owner = User::factory()->create();

        $this->actingAs($owner)
            ->get(route('pet.profile', $this->petWithPost(LostPet::class, $owner)))
            ->assertOk()
            ->assertSee('Buscá a Rocky junto a la comunidad')
            ->assertSee(self::WHATSAPP_URL)
            ->assertSee(self::TELEGRAM_URL);
    }

    public function test_owner_of_an_active_found_post_is_invited_from_the_post(): void
    {
        $this->setInvites();
        $owner = User::factory()->create();

        $this->actingAs($owner)
            ->get(route('pet.profile', $this->petWithPost(FoundPet::class, $owner)))
            ->assertOk()
            ->assertSee('Ayudanos a que Rocky vuelva a casa')
            ->assertSee(self::WHATSAPP_URL);
    }

    public function test_visitors_of_the_post_do_not_see_the_invites(): void
    {
        $this->setInvites();
        $pet = $this->petWithPost(LostPet::class, User::factory()->create());

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee(self::WHATSAPP_URL)
            ->assertDontSee(self::TELEGRAM_URL);

        $this->actingAs(User::factory()->create())
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee(self::WHATSAPP_URL)
            ->assertDontSee(self::TELEGRAM_URL);
    }

    public function test_owner_of_a_closed_post_is_not_invited(): void
    {
        $this->setInvites();
        $owner = User::factory()->create();

        $this->actingAs($owner)
            ->get(route('pet.profile', $this->petWithPost(LostPet::class, $owner, PostStatus::REUNITED->value)))
            ->assertOk()
            ->assertDontSee(self::WHATSAPP_CTA);
    }
}
