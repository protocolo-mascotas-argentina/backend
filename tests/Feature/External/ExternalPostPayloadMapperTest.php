<?php

namespace Tests\Feature\External;

use App\Models\ExternalPost;
use App\Services\External\ExternalPostPayloadMapper;
use App\Utils\Enums\FormType;
use App\Utils\Enums\Gender;
use App\Utils\Enums\Species;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ExternalPostPayloadMapper::class)]
class ExternalPostPayloadMapperTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function makePost(): ExternalPost
    {
        return new ExternalPost([
            'external_id' => 'X1',
            'handle' => 'refugio',
            'original_url' => 'https://www.instagram.com/p/X1/',
            'raw' => ['timestamp' => '2026-06-01T10:00:00Z'],
        ]);
    }

    public function test_it_maps_a_lost_dog_classification(): void
    {
        $mapper = new ExternalPostPayloadMapper;

        $result = $mapper->map($this->makePost(), [
            'is_pet_post' => true,
            'post_type' => 'LOST',
            'species' => 'DOG',
            'gender' => 'FEMALE',
            'pet_name' => 'Luna',
            'breed' => 'Caniche',
            'size' => 'SMALL',
            'colors' => ['negro', 'blanco'],
            'location_state' => 'Buenos Aires',
            'location_city' => 'La Plata',
            'location_zone' => '',
            'event_date' => '2026-05-20',
            'contact_phone' => '+5492211234567',
            'contact_instagram' => 'dueña_luna',
            'description' => 'Perrita perdida en La Plata',
        ], 'evt-1');

        $this->assertNotNull($result);
        $this->assertSame(FormType::LOST_DOG->value, $result['form_type']);
        $this->assertSame(Species::DOG->value, $result['species']);

        $request = $result['request'];
        $this->assertSame('Luna', $request['pet_name']);
        $this->assertSame(Gender::FEMALE->value, $request['pet_gender']);
        $this->assertSame('negro|blanco', $request['pet_colors']);
        $this->assertSame(2, $request['pet_size']);
        $this->assertSame(2026, $request['year']);
        $this->assertSame(5, $request['month']);
        $this->assertSame(20, $request['day']);
        $this->assertSame('https://www.instagram.com/p/X1/', $request['link_instagram']);
        $this->assertSame(1, $request['privacy_level']);
        $this->assertSame('+5492211234567', $request['contact_phone']);
        $this->assertSame('dueña_luna', $request['contact_instagram']);
    }

    public function test_it_leaves_contact_phone_null_when_absent(): void
    {
        $mapper = new ExternalPostPayloadMapper;

        $result = $mapper->map($this->makePost(), [
            'is_pet_post' => true,
            'post_type' => 'FOUND',
            'species' => 'DOG',
            'gender' => 'MALE',
            'pet_name' => '',
            'breed' => '',
            'size' => 'MEDIUM',
            'colors' => ['marrón'],
            'contact_phone' => '',
            'contact_instagram' => '',
            'description' => 'Perro encontrado',
        ], 'evt-2');

        $this->assertNotNull($result);
        $this->assertNull($result['request']['contact_phone']);
        $this->assertSame('refugio', $result['request']['contact_instagram']);
    }

    public function test_it_returns_null_when_not_a_pet_post(): void
    {
        $mapper = new ExternalPostPayloadMapper;

        $result = $mapper->map($this->makePost(), [
            'is_pet_post' => false,
            'post_type' => 'UNKNOWN',
            'species' => 'UNKNOWN',
        ], 'evt-1');

        $this->assertNull($result);
    }

    public function test_it_returns_null_for_unknown_species(): void
    {
        $mapper = new ExternalPostPayloadMapper;

        $result = $mapper->map($this->makePost(), [
            'is_pet_post' => true,
            'post_type' => 'FOUND',
            'species' => 'UNKNOWN',
        ], 'evt-1');

        $this->assertNull($result);
    }
}
