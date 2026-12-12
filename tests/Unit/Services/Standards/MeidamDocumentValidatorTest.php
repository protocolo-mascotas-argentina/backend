<?php

namespace Tests\Unit\Services\Standards;

use App\Services\Standards\MeidamDocumentValidator;
use App\Services\Standards\MeidamStandard;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(MeidamDocumentValidator::class)]
class MeidamDocumentValidatorTest extends TestCase
{
    public function test_every_published_example_is_valid(): void
    {
        $standard = app(MeidamStandard::class);

        foreach ($standard->versions() as $version) {
            foreach ($standard->examples($standard->read($version)) as $example) {
                $this->assertSame([], $this->validate($example['document'], $version), "{$version} {$example['label']} example is invalid.");
            }
        }
    }

    public function test_unknown_keys_and_fields_are_rejected(): void
    {
        $errors = $this->validate([...$this->lost(), 'owner' => [], 'pet' => [...$this->lost()['pet'], 'phone' => '1155550000']]);

        $this->assertSame(['Clave desconocida.'], $errors['owner']);
        $this->assertSame(['Campo desconocido.'], $errors['pet.phone']);
    }

    public function test_required_fields_types_and_closed_lists(): void
    {
        $document = $this->lost();
        unset($document['lost_pet']['lost_at']);
        $document['pet']['size'] = '3';
        $document['pet']['gender'] = 'X';
        $document['pet']['coat_color_1'] = '#123456';
        $document['lost_pet']['location']['lat'] = -95;

        $errors = $this->validate($document);

        $this->assertSame(['Es obligatorio.'], $errors['lost_pet.lost_at']);
        $this->assertSame(['Se espera integer.'], $errors['pet.size']);
        $this->assertSame(['No es un valor admitido.'], $errors['pet.gender']);
        $this->assertSame(['No es un color de la paleta coat.'], $errors['pet.coat_color_1']);
        $this->assertSame(['Debe ser al menos -90.'], $errors['lost_pet.location.lat']);
    }

    public function test_formats_and_patterns(): void
    {
        $document = $this->lost();
        $document['lost_pet']['reported_at'] = '16/11/2026';
        $document['lost_pet']['origin']['publisher'] = 'no es un dominio';
        $document['lost_pet']['origin']['id'] = 'a,b';
        $document['lost_pet']['location']['country'] = 'Argentina';

        $errors = $this->validate($document);

        $this->assertSame(['No es un date válido.'], $errors['lost_pet.reported_at']);
        $this->assertSame(['No es un hostname válido.'], $errors['lost_pet.origin.publisher']);
        $this->assertSame(['No tiene el formato esperado.'], $errors['lost_pet.origin.id']);
        $this->assertSame(['No tiene el formato esperado.'], $errors['lost_pet.location.country']);
    }

    public function test_photos_are_a_bounded_list_of_photo_structures(): void
    {
        $document = $this->lost();
        $document['pet']['photos'] = array_fill(0, 11, ['url' => 'https://example.org/a.jpg']);

        $this->assertSame(['Admite hasta 10 elementos.'], $this->validate($document)['pet.photos']);

        $document['pet']['photos'] = [['thumbnail_url' => 'no-url']];
        $errors = $this->validate($document);

        $this->assertSame(['Es obligatorio.'], $errors['pet.photos.0.url']);
        $this->assertSame(['No es un uri válido.'], $errors['pet.photos.0.thumbnail_url']);
    }

    public function test_a_document_carries_a_single_case(): void
    {
        $found = collect(app(MeidamStandard::class)->examples(app(MeidamStandard::class)->read('0.3.0')))->firstWhere('key', 'found_pet')['document'];

        $errors = $this->validate([...$this->lost(), 'found_pet' => $found['found_pet']]);

        $this->assertSame(['Un documento lleva uno solo de lost_pet, found_pet, seen_pet.'], $errors['lost_pet,found_pet']);
    }

    public function test_the_version_must_match(): void
    {
        $this->assertSame(['Se espera 0.3.0.'], $this->validate([...$this->lost(), 'meidam_version' => '0.2.0'])['meidam_version']);
        $this->assertSame(['MEIDAM-AR 9.9.9 no existe.'], app(MeidamDocumentValidator::class)->validate($this->lost(), '9.9.9')['meidam_version']);
    }

    /**
     * @param  array<mixed>  $document
     * @return array<string, list<string>>
     */
    private function validate(array $document, string $version = '0.3.0'): array
    {
        return app(MeidamDocumentValidator::class)->validate($document, $version);
    }

    /**
     * @return array<string, mixed>
     */
    private function lost(): array
    {
        return collect(app(MeidamStandard::class)->examples(app(MeidamStandard::class)->read('0.3.0')))->firstWhere('key', 'lost_pet')['document'];
    }
}
