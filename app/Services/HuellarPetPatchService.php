<?php

namespace App\Services;

use App\Models\Pet;
use App\Utils\Enums\Collar;
use InvalidArgumentException;

class HuellarPetPatchService
{
    public function __construct(private readonly ColorTranslatorService $colorTranslator) {}

    /**
     * @return array<string, array{name: string, description: string, source: string, target: string}>
     */
    public function listAvailablePatches(): array
    {
        return [
            'natural_description_to_description' => [
                'name' => 'Descripción natural -> descripción',
                'description' => 'Copia huellar_details.natural_description en la descripción de la mascota si está vacía.',
                'source' => 'huellar_details.natural_description',
                'target' => 'pet.description',
            ],
            'physical_attributes_to_pet' => [
                'name' => 'Atributos físicos -> mascota',
                'description' => 'Completa tamaño, colores de pelaje, ojos, largo de pelo, cola y collar desde Huellar, sólo en los campos que estén vacíos.',
                'source' => 'huellar_details',
                'target' => 'pet.*',
            ],
        ];
    }

    /**
     * @return array{status: string, msg: string}
     */
    public function applyPatch(Pet $pet, string $patchKey): array
    {
        return match ($patchKey) {
            'natural_description_to_description' => $this->applyNaturalDescriptionToDescription($pet),
            'physical_attributes_to_pet' => $this->applyPhysicalAttributesToPet($pet),
            default => throw new InvalidArgumentException('Patch no reconocido.'),
        };
    }

    /**
     * @return array{status: string, msg: string}
     */
    private function applyNaturalDescriptionToDescription(Pet $pet): array
    {
        if (blank($pet->huellar_details)) {
            return [
                'status' => 'skipped',
                'msg' => 'No hay datos de Huellar para aplicar parches.',
            ];
        }

        if (filled($pet->description)) {
            return [
                'status' => 'skipped',
                'msg' => 'Se omitió el parche porque la mascota ya tiene una descripción cargada.',
            ];
        }

        $naturalDescription = data_get($this->huellarData($pet), 'natural_description');

        if (blank($naturalDescription)) {
            return [
                'status' => 'skipped',
                'msg' => 'Se omitió el parche porque Huellar no devolvió natural_description.',
            ];
        }

        $pet->description = trim((string) $naturalDescription);
        $pet->save();

        return [
            'status' => 'applied',
            'msg' => 'Descripción de mascota actualizada desde Huellar.',
        ];
    }

    /**
     * Fills the pet's fine-grained physical fields (size, coat colors, eyes,
     * coat length, tail, collar) from Huellar, touching only fields that are
     * currently empty so manual/originally-scraped data is never overwritten.
     *
     * @return array{status: string, msg: string}
     */
    private function applyPhysicalAttributesToPet(Pet $pet): array
    {
        if (blank($pet->huellar_details)) {
            return [
                'status' => 'skipped',
                'msg' => 'No hay datos de Huellar para aplicar parches.',
            ];
        }

        $data = $this->huellarData($pet);
        $applied = [];

        if (blank($pet->size) && filled($size = data_get($data, 'size'))) {
            $pet->size = $size;
            $applied[] = 'tamaño';
        }

        if (blank($pet->coat_length) && filled($coatLength = data_get($data, 'coat_length'))) {
            $pet->coat_length = $coatLength;
            $applied[] = 'largo de pelo';
        }

        if (blank($pet->coat_color_1) && blank($pet->coat_color_2) && blank($pet->coat_color_3)) {
            if ($this->fillCoatColors($pet, $data)) {
                $applied[] = 'colores de pelaje';
            }
        }

        if (blank($pet->eyes_color) && filled($eyesLabel = data_get($data, 'eyes_color'))) {
            $eyesHex = $this->colorTranslator->eyesColorToHex($eyesLabel, (string) ($pet->species ?: 'D'));
            if (filled($eyesHex)) {
                $pet->eyes_color = $eyesHex;
                $applied[] = 'color de ojos';
            }
        }

        if (is_null($pet->tail_length)) {
            $tail = $this->resolveTailLength(data_get($data, 'tail_length'));
            if (! is_null($tail)) {
                $pet->tail_length = $tail;
                $applied[] = 'cola';
            }
        }

        if (blank($pet->collar) && filled($collarValue = data_get($data, 'collar'))) {
            $collar = $this->resolveCollar((string) $collarValue);
            $pet->collar = $collar;
            $applied[] = 'collar';

            if ($collar === Collar::YES->value && filled($collarColorLabel = data_get($data, 'collar_color'))) {
                $collarHex = $this->colorTranslator->collarColorToHex($collarColorLabel);
                if (filled($collarHex)) {
                    $pet->collar_color = $collarHex;
                }
            }
        }

        if (blank($pet->collar_description) && filled($collarDescription = data_get($data, 'collar_description'))) {
            $pet->collar_description = $collarDescription;
            $applied[] = 'descripción de collar';
        }

        if (empty($applied)) {
            return [
                'status' => 'skipped',
                'msg' => 'Se omitió el parche porque no había campos vacíos que Huellar pudiera completar.',
            ];
        }

        $pet->save();

        return [
            'status' => 'applied',
            'msg' => 'Atributos completados desde Huellar: '.implode(', ', $applied).'.',
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function fillCoatColors(Pet $pet, array $data): bool
    {
        $coatColors = data_get($data, 'coat_colors', []);

        if (! is_array($coatColors) || empty($coatColors)) {
            return false;
        }

        $hexes = [];
        foreach (array_slice($coatColors, 0, 3) as $label) {
            $hex = $this->colorTranslator->coatColorToHex((string) $label);
            if (filled($hex)) {
                $hexes[] = $hex;
            }
        }

        if (empty($hexes)) {
            return false;
        }

        $pet->coat_color_1 = $hexes[0] ?? null;
        $pet->coat_color_2 = $hexes[1] ?? null;
        $pet->coat_color_3 = $hexes[2] ?? null;
        $pet->colors = implode('|', $hexes);

        return true;
    }

    /**
     * Huellar wraps its payload in a top-level "data" key; unwrap it
     * transparently while tolerating already-flat (legacy) responses.
     *
     * @return array<string, mixed>
     */
    private function huellarData(Pet $pet): array
    {
        $details = $pet->huellar_details;

        if (! is_array($details)) {
            return [];
        }

        $nested = data_get($details, 'data');

        return is_array($nested) ? $nested : $details;
    }

    private function resolveTailLength(mixed $tailLength): ?int
    {
        if (is_null($tailLength)) {
            return null;
        }

        if (is_numeric($tailLength)) {
            $value = (int) $tailLength;

            return in_array($value, [0, 1], true) ? $value : null;
        }

        if (is_string($tailLength)) {
            $normalized = strtolower(trim($tailLength));

            if (in_array($normalized, ['0', 'no', 'none', 'absent', 'missing', 'docked', 'short', 'bobtail', 'tailless', 'sin_cola', 'cortada'], true)) {
                return 0;
            }

            if (in_array($normalized, ['1', 'yes', 'present', 'natural', 'full', 'long', 'con_cola', 'cola'], true)) {
                return 1;
            }
        }

        return null;
    }

    private function resolveCollar(string $collarValue): string
    {
        return match ($collarValue) {
            'Yes' => Collar::YES->value,
            'No' => Collar::NO->value,
            default => Collar::UNDETERMINED->value,
        };
    }
}
