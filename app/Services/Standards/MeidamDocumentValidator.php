<?php

namespace App\Services\Standards;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Checks a MEIDAM-AR document against a frozen version of the standard: only
 * documented keys, required ones present, the right types, values from the
 * closed lists and palettes, and the field constraints.
 *
 * It reads the same file the published page and JSON Schema come from, so what
 * we accept and what we promise can't drift apart.
 */
class MeidamDocumentValidator
{
    public function __construct(private MeidamStandard $standard) {}

    /**
     * Errors by field path in dot notation; empty when the document is valid.
     *
     * @param  array<mixed>  $document
     * @return array<string, list<string>>
     */
    public function validate(array $document, string $version): array
    {
        $standard = $this->standard->read($version);

        if ($standard === null) {
            return ['meidam_version' => ["MEIDAM-AR {$version} no existe."]];
        }

        $errors = [];

        if (($document['meidam_version'] ?? null) !== $version) {
            $errors['meidam_version'][] = "Se espera {$version}.";
        }

        $entities = collect($standard['entities'])->keyBy('key');
        $carried = $entities->reject(fn (array $entity): bool => $entity['embedded'] ?? false)->only(array_keys($document));

        foreach (array_diff(array_keys($document), ['$schema', 'meidam_version'], $carried->keys()->all()) as $unknown) {
            $errors[(string) $unknown][] = 'Clave desconocida.';
        }

        foreach ($carried->whereNotNull('exclusive')->groupBy('exclusive', preserveKeys: true) as $group => $members) {
            if ($members->count() > 1) {
                $errors[$members->keys()->implode(',')][] = 'Un documento lleva uno solo de '.$entities->where('exclusive', $group)->keys()->implode(', ').'.';
            }
        }

        foreach ($carried as $key => $entity) {
            $this->entity($standard, $entities, (string) $key, $document[$key], (string) $key, $errors);
        }

        return $errors;
    }

    /**
     * @param  array<string, mixed>  $standard
     * @param  Collection<string, array<string, mixed>>  $entities
     * @param  array<string, list<string>>  $errors
     */
    private function entity(array $standard, Collection $entities, string $key, mixed $value, string $path, array &$errors): void
    {
        if (! is_array($value) || array_is_list($value) && $value !== []) {
            $errors[$path][] = 'Se espera un objeto.';

            return;
        }

        $fields = collect($entities[$key]['groups'])->flatMap(fn (array $group): array => $group['fields'])->keyBy('name');

        foreach ($fields->where('required', true)->keys() as $name) {
            if (! isset($value[$name])) {
                $errors[$path.'.'.$name][] = 'Es obligatorio.';
            }
        }

        foreach ($value as $name => $item) {
            if (! $fields->has($name)) {
                $errors[$path.'.'.$name][] = 'Campo desconocido.';

                continue;
            }

            if ($item !== null) {
                $this->field($standard, $entities, $fields[$name], $item, $path.'.'.$name, $errors);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $standard
     * @param  Collection<string, array<string, mixed>>  $entities
     * @param  array<string, mixed>  $field
     * @param  array<string, list<string>>  $errors
     */
    private function field(array $standard, Collection $entities, array $field, mixed $value, string $path, array &$errors): void
    {
        if (isset($field['ref'])) {
            $this->entity($standard, $entities, $field['ref'], $value, $path, $errors);

            return;
        }

        if (isset($field['items'])) {
            if (! is_array($value) || ! array_is_list($value)) {
                $errors[$path][] = 'Se espera una lista.';

                return;
            }

            if (count($value) > ($field['maxItems'] ?? PHP_INT_MAX)) {
                $errors[$path][] = 'Admite hasta '.$field['maxItems'].' elementos.';
            }

            foreach ($value as $index => $item) {
                $this->entity($standard, $entities, $field['items'], $item, $path.'.'.$index, $errors);
            }

            return;
        }

        $message = match (true) {
            ! $this->hasType($value, $field['type']) => 'Se espera '.$field['type'].'.',
            isset($field['values']) && ! in_array($value, array_column($field['values'], 'code'), true) => 'No es un valor admitido.',
            isset($field['palette']) && ! in_array($value, array_column($standard['palettes'][$field['palette']], 'code'), true) => 'No es un color de la paleta '.$field['palette'].'.',
            isset($field['pattern']) && ! preg_match('/'.$field['pattern'].'/', $value) => 'No tiene el formato esperado.',
            isset($field['maxLength']) && mb_strlen($value) > $field['maxLength'] => 'Admite hasta '.$field['maxLength'].' caracteres.',
            isset($field['minimum']) && $value < $field['minimum'] => 'Debe ser al menos '.$field['minimum'].'.',
            isset($field['maximum']) && $value > $field['maximum'] => 'Debe ser como mucho '.$field['maximum'].'.',
            isset($field['format']) && ! $this->hasFormat($value, $field['format']) => 'No es un '.$field['format'].' válido.',
            default => null,
        };

        if ($message !== null) {
            $errors[$path][] = $message;
        }
    }

    private function hasType(mixed $value, string $type): bool
    {
        return match ($type) {
            'string' => is_string($value),
            'integer' => is_int($value),
            'number' => is_int($value) || is_float($value),
            'boolean' => is_bool($value),
            default => true,
        };
    }

    private function hasFormat(string $value, string $format): bool
    {
        return match ($format) {
            'date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 && Carbon::canBeCreatedFromFormat($value, 'Y-m-d'),
            'uri' => filter_var($value, FILTER_VALIDATE_URL) !== false,
            'hostname' => filter_var($value, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false && str_contains($value, '.'),
            default => true,
        };
    }
}
