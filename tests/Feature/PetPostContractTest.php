<?php

namespace Tests\Feature;

use App\Contracts\PetPost;
use App\Enums\PetPostKind;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Traits\IsPetPost;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

#[CoversClass(PetPostKind::class)]
#[CoversClass(IsPetPost::class)]
class PetPostContractTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config(['media-library.disk_name' => 'public']);
    }

    /**
     * @return array<string, array{class-string<PetPost>, PetPostKind, string}>
     */
    public static function postKinds(): array
    {
        return [
            'lost' => [LostPet::class, PetPostKind::Lost, 'lost_at'],
            'found' => [FoundPet::class, PetPostKind::Found, 'found_at'],
            'seen' => [SeenPet::class, PetPostKind::Seen, 'seen_at'],
        ];
    }

    #[DataProvider('postKinds')]
    public function test_every_post_kind_reports_itself_without_the_caller_branching(string $model, PetPostKind $kind, string $column): void
    {
        $post = $this->makePost($model);

        $this->assertInstanceOf(PetPost::class, $post);
        $this->assertSame($kind, $post->kind());
        $this->assertSame($column, $post->occurredAtColumn());
        $this->assertSame($column, $kind->dateColumn());
        $this->assertSame($model, $kind->modelClass());
    }

    #[DataProvider('postKinds')]
    public function test_occurred_at_returns_the_kinds_own_date(string $model, PetPostKind $kind, string $column): void
    {
        $post = $this->makePost($model, [$column => '2026-03-04']);

        $this->assertNotNull($post->occurredAt());
        $this->assertSame('2026-03-04', $post->occurredAt()->toDateString());
        $this->assertSame($post->{$column}->toDateString(), $post->occurredAt()->toDateString());
    }

    /**
     * The bug this module closes: `SeenPet` never consulted the Media Library,
     * so a sighting whose photo lives there served nothing at all.
     */
    #[DataProvider('postKinds')]
    public function test_every_post_kind_serves_a_media_library_photo(string $model, PetPostKind $kind, string $column): void
    {
        $post = $this->makePost($model);
        $this->attachPhoto($post->petable);

        $picture = $post->fresh()->getPictureURL();

        $this->assertNotNull($picture, $model.' did not serve its Media Library photo');
        $this->assertStringNotContainsString('/storage/uploads/', $picture);
        $this->assertNotNull($post->fresh()->getThumbnailURL());
    }

    #[DataProvider('postKinds')]
    public function test_gallery_lists_every_public_photo(string $model, PetPostKind $kind, string $column): void
    {
        $post = $this->makePost($model);
        $this->attachPhoto($post->petable);
        $this->attachPhoto($post->petable);

        $this->assertCount(2, $post->fresh()->getGalleryURLs());
    }

    #[DataProvider('postKinds')]
    public function test_picture_is_null_when_there_is_no_photo_anywhere(string $model, PetPostKind $kind, string $column): void
    {
        $post = $this->makePost($model);

        $this->assertNull($post->getPictureURL());
        $this->assertNull($post->getThumbnailURL());
        $this->assertSame([], $post->getGalleryURLs());
    }

    #[DataProvider('postKinds')]
    public function test_contact_details_stay_hidden_on_a_private_post(string $model, PetPostKind $kind, string $column): void
    {
        $post = $this->makePost($model, ['privacy_level' => 3]);

        $this->assertFalse($post->shouldDisplayContactInfo());
        $this->assertSame(3, $post->getPrivacyLevel());
    }

    #[DataProvider('postKinds')]
    public function test_contact_details_are_public_at_level_one(string $model, PetPostKind $kind, string $column): void
    {
        $post = $this->makePost($model, ['privacy_level' => 1]);

        $this->assertTrue($post->shouldDisplayContactInfo());
    }

    #[DataProvider('postKinds')]
    public function test_contact_details_stay_hidden_once_the_post_is_closed(string $model, PetPostKind $kind, string $column): void
    {
        $post = $this->makePost($model, [
            'privacy_level' => 1,
            'status' => PostStatus::REUNITED->value,
        ]);

        $this->assertFalse($post->shouldDisplayContactInfo());
    }

    public function test_kind_values_cover_the_three_post_tables(): void
    {
        $this->assertSame(['lost', 'found', 'seen'], PetPostKind::values());
    }

    /**
     * @param  class-string<PetPost>  $model
     * @param  array<string, mixed>  $attributes
     */
    private function makePost(string $model, array $attributes = []): PetPost
    {
        $pet = Pet::factory()->create();

        return $model::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            ...$attributes,
        ])->refresh();
    }

    private function attachPhoto(Pet $pet): Media
    {
        return $pet->addMediaFromString($this->createMinimalJpeg())
            ->usingFileName('photo-'.uniqid().'.jpg')
            ->toMediaCollection('photos');
    }

    private function createMinimalJpeg(): string
    {
        $image = imagecreatetruecolor(100, 100);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 0, 0));

        ob_start();
        imagejpeg($image, null, 85);
        $content = ob_get_clean();

        imagedestroy($image);

        return $content;
    }
}
