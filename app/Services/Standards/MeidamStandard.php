<?php

namespace App\Services\Standards;

use App\Traits\ReadsFrozenVersions;
use Illuminate\Support\Collection;

/**
 * MEIDAM-AR, the open data exchange standard for pets published by Misión Mascota.
 *
 * Every released version is a frozen JSON file in the spec repository
 * (protocolo-mascotas-argentina/MEIDAM-AR, installed by Composer). Pages and
 * JSON Schemas are rendered from those files, never from the live enums, so a
 * code change can't silently rewrite a published version:
 * DevelopersStandardPageTest flags the drift instead.
 */
class MeidamStandard
{
    use ReadsFrozenVersions;

    /**
     * The JSON Schema (draft 2020-12) of a MEIDAM-AR document: the version envelope
     * carrying one entity per key. Entities sharing an exclusive group (lost_pet,
     * found_pet, seen_pet) can't travel together; embedded ones (a location) only
     * appear inside another entity.
     *
     * @param  array<string, mixed>  $standard
     * @return array<string, mixed>
     */
    public function jsonSchema(array $standard, string $id): array
    {
        $properties = [
            '$schema' => ['type' => 'string', 'format' => 'uri'],
            'meidam_version' => ['const' => $standard['version']],
        ];

        foreach ($this->documentEntities($standard) as $entity) {
            $properties[$entity['key']] = ['$ref' => '#/$defs/'.$entity['key']];
        }

        $schema = [
            '$schema' => 'https://json-schema.org/draft/2020-12/schema',
            '$id' => $id,
            'title' => $standard['acronym'].' '.$standard['version'],
            'description' => $this->schemaDescription($standard),
            'type' => 'object',
            'required' => ['meidam_version'],
            'properties' => $properties,
            'additionalProperties' => false,
        ];

        $conflicts = $this->exclusiveGroups($standard)
            ->flatMap(fn (Collection $keys): array => $keys->crossJoin($keys)
                ->filter(fn (array $pair): bool => $pair[0] < $pair[1])
                ->map(fn (array $pair): array => ['required' => $pair])
                ->values()
                ->all())
            ->values();

        if ($conflicts->isNotEmpty()) {
            $schema['not'] = ['anyOf' => $conflicts->all()];
        }

        return [...$schema, '$defs' => $this->definitions($standard)];
    }

    /**
     * One document per entity of an exclusive group (a lost, a found and a seen
     * case), each carrying the example of every entity outside the group. A version
     * without exclusive entities has a single, unlabelled document.
     *
     * @param  array<string, mixed>  $standard
     * @return list<array{key: ?string, label: ?string, document: array<string, mixed>}>
     */
    public function examples(array $standard): array
    {
        $entities = $this->documentEntities($standard);
        $shared = $entities->filter(fn (array $entity): bool => ! isset($entity['exclusive']));
        $document = fn (array $chosen): array => [
            'meidam_version' => $standard['version'],
            ...$entities
                ->filter(fn (array $entity): bool => $shared->contains($entity) || $entity === $chosen)
                ->mapWithKeys(fn (array $entity): array => [$entity['key'] => $entity['example']])
                ->all(),
        ];

        $examples = $entities
            ->filter(fn (array $entity): bool => isset($entity['exclusive']))
            ->map(fn (array $entity): array => ['key' => $entity['key'], 'label' => $entity['label'], 'document' => $document($entity)])
            ->values()
            ->all();

        return $examples ?: [['key' => null, 'label' => null, 'document' => $document([])]];
    }

    /**
     * The other keys a document can't carry together with this entity.
     *
     * @param  array<string, mixed>  $standard
     * @param  array<string, mixed>  $entity
     * @return list<string>
     */
    public function exclusiveWith(array $standard, array $entity): array
    {
        if (! isset($entity['exclusive'])) {
            return [];
        }

        return $this->exclusiveGroups($standard)->get($entity['exclusive'], collect())
            ->reject(fn (string $key): bool => $key === $entity['key'])
            ->values()
            ->all();
    }

    /**
     * Entities carried under their own key in a document, in order.
     *
     * @param  array<string, mixed>  $standard
     * @return Collection<int, array<mixed>>
     */
    private function documentEntities(array $standard): Collection
    {
        return collect($standard['entities'])
            ->filter(fn (mixed $entity): bool => is_array($entity) && ! ($entity['embedded'] ?? false))
            ->values();
    }

    /**
     * @param  array<string, mixed>  $standard
     * @return Collection<string, Collection<int, string>>
     */
    private function exclusiveGroups(array $standard): Collection
    {
        $groups = [];

        foreach ($this->documentEntities($standard) as $entity) {
            if (is_string($entity['exclusive'] ?? null) && is_string($entity['key'])) {
                $groups[$entity['exclusive']][] = $entity['key'];
            }
        }

        return collect($groups)->map(fn (array $keys): Collection => collect($keys));
    }

    /**
     * @param  array<string, mixed>  $standard
     * @return array<string, mixed>
     */
    private function definitions(array $standard): array
    {
        $definitions = [];

        foreach ($standard['palettes'] as $key => $colors) {
            $definitions['palette_'.$key] = [
                'type' => 'string',
                'oneOf' => $this->constants($colors),
            ];
        }

        foreach ($standard['entities'] as $entity) {
            $fields = collect($entity['groups'])->flatMap(fn (array $group): array => $group['fields']);

            $definitions[$entity['key']] = [
                'title' => $entity['label'],
                'description' => $entity['description'],
                'type' => 'object',
                'required' => $fields->where('required', true)->pluck('name')->values()->all(),
                'properties' => $fields->mapWithKeys(fn (array $field): array => [$field['name'] => $this->property($field)])->all(),
                'additionalProperties' => false,
            ];
        }

        return $definitions;
    }

    /**
     * @param  array<string, mixed>  $field
     * @return array<string, mixed>
     */
    private function property(array $field): array
    {
        $property = match (true) {
            isset($field['palette']) => ['$ref' => '#/$defs/palette_'.$field['palette']],
            isset($field['ref']) => ['$ref' => '#/$defs/'.$field['ref']],
            isset($field['items']) => array_filter([
                'type' => 'array',
                'items' => ['$ref' => '#/$defs/'.$field['items']],
                'maxItems' => $field['maxItems'] ?? null,
            ], fn (mixed $value): bool => $value !== null),
            default => array_filter([
                'type' => $field['type'],
                'format' => $field['format'] ?? null,
                'maxLength' => $field['maxLength'] ?? null,
                'pattern' => $field['pattern'] ?? null,
                'minimum' => $field['minimum'] ?? null,
                'maximum' => $field['maximum'] ?? null,
                'oneOf' => isset($field['values']) ? $this->constants($field['values']) : null,
            ], fn (mixed $value): bool => $value !== null),
        };

        $property['title'] = $field['label'];

        if ($description = $this->fieldDescription($field)) {
            $property['description'] = $description;
        }

        if (isset($field['deprecated'])) {
            $property['deprecated'] = true;
        }

        if ($field['required'] ?? false) {
            return $property;
        }

        return [
            'anyOf' => [$property, ['type' => 'null']],
        ];
    }

    /**
     * Each value as a constant carrying its Spanish label, so the schema alone says
     * what every code means.
     *
     * @param  list<array{code: string|int, label: string}>  $values
     * @return list<array{const: string|int, title: string}>
     */
    private function constants(array $values): array
    {
        return array_map(fn (array $value): array => ['const' => $value['code'], 'title' => $value['label']], $values);
    }

    /**
     * @param  array<string, mixed>  $field
     */
    public function fieldDescription(array $field): string
    {
        return collect([
            isset($field['unit']) ? 'Unidad: '.$field['unit'].'.' : null,
            $field['notes'] ?? null,
            isset($field['deprecated']) ? 'Obsoleto: usar '.$field['deprecated'].'.' : null,
        ])->filter()->implode(' ');
    }

    /**
     * @param  array<string, mixed>  $standard
     */
    private function schemaDescription(array $standard): string
    {
        return collect([
            $standard['title'].'. Publicado por '.$standard['publisher'].', '.$standard['released_at'].', '.$standard['license']['name'].'.',
            ...$standard['purpose'],
            'Convenciones:',
            ...array_map(fn (array $convention): string => '- '.$convention['term'].': '.$convention['text'], $standard['conventions']),
        ])->implode("\n");
    }

    protected function directory(): string
    {
        return config('biz.meidam.path').'/standard';
    }
}
