<?php

namespace App\Services\Standards;

/**
 * A MEIDAM-AR version as plain Markdown: the same frozen document the HTML page
 * shows, without the site around it, for agents and anyone reading it raw.
 */
class MeidamMarkdown
{
    public function __construct(private MeidamStandard $standard) {}

    /**
     * @param  array<string, mixed>  $standard
     * @param  list<array{label: ?string, json: string}>  $examples
     */
    public function render(array $standard, string $schemaUrl, array $examples): string
    {
        $lines = [
            '# '.$standard['acronym'].' '.$standard['version'],
            '',
            $standard['title'].'.',
            '',
            '- Versión: '.$standard['version'],
            '- Estado: '.($standard['status'] === 'draft' ? 'Borrador' : 'Publicado'),
            '- Fecha de publicación: '.$standard['released_at'],
            '- Editor: '.$standard['publisher'],
            '- Licencia: ['.$standard['license']['name'].']('.$standard['license']['url'].')',
            '- JSON Schema: <'.$schemaUrl.'>',
            '',
            '## Propósito',
            '',
            ...$this->paragraphs($standard['purpose']),
            '## Convenciones',
            '',
            ...array_map(fn (array $convention): string => '- **'.$convention['term'].'**: '.$convention['text'], $standard['conventions']),
            '',
        ];

        foreach ($standard['entities'] as $entity) {
            array_push($lines, '## `'.$entity['key'].'` · '.$entity['label'], '', $entity['description'], '');

            if ($entity['embedded'] ?? false) {
                array_push($lines, 'Estructura anidada: no es una clave del documento.', '');
            }

            if ($exclusive = $this->standard->exclusiveWith($standard, $entity)) {
                array_push($lines, 'Excluyente: un documento no la lleva junto a '.collect($exclusive)->map(fn (string $key): string => '`'.$key.'`')->implode(' ni ').'.', '');
            }

            foreach ($entity['groups'] as $group) {
                array_push($lines, '### '.$group['label'], '', '| Campo | Tipo | Etiqueta | Valores |', '| --- | --- | --- | --- |');

                foreach ($group['fields'] as $field) {
                    $lines[] = '| '.implode(' | ', [
                        $this->name($field),
                        $this->type($field),
                        $this->cell($field['label']),
                        $this->values($field),
                    ]).' |';
                }

                $lines[] = '';
            }
        }

        $lines[] = '## Paletas de colores';
        $lines[] = '';

        foreach ($standard['palettes'] as $key => $colors) {
            array_push($lines, '### `'.$key.'`', '');
            array_push($lines, ...array_map(fn (array $color): string => '- `'.$color['code'].'` '.$color['label'], $colors));
            $lines[] = '';
        }

        $lines[] = count($examples) === 1 ? '## Ejemplo' : '## Ejemplos';
        $lines[] = '';

        foreach ($examples as $example) {
            if ($example['label'] !== null) {
                array_push($lines, '### '.$example['label'], '');
            }

            array_push($lines, '```json', $example['json'], '```', '');
        }

        if ($standard['planned']) {
            array_push($lines, '## Previsto', '', ...array_map(fn (string $item): string => '- '.$item, $standard['planned']));
            $lines[] = '';
        }

        array_push($lines, '## Historial de versiones', '');
        array_push($lines, ...array_map(fn (array $entry): string => '- **'.$entry['version'].'** ('.$entry['date'].'): '.$entry['text'], $standard['changelog']));

        return implode("\n", $lines)."\n";
    }

    /**
     * @param  list<string>  $paragraphs
     * @return list<string>
     */
    private function paragraphs(array $paragraphs): array
    {
        return collect($paragraphs)->flatMap(fn (string $paragraph): array => [$paragraph, ''])->all();
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function name(array $field): string
    {
        return collect([
            '`'.$field['name'].'`',
            ($field['required'] ?? false) ? '**requerido**' : null,
            isset($field['deprecated']) ? '*obsoleto*' : null,
        ])->filter()->implode(' ');
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function type(array $field): string
    {
        return collect([
            $field['type'].(isset($field['format']) ? ' ('.$field['format'].')' : ''),
            isset($field['maxLength']) ? '≤ '.$field['maxLength'] : null,
        ])->filter()->implode(', ');
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function values(array $field): string
    {
        return $this->cell(collect([
            isset($field['values'])
                ? collect($field['values'])->map(fn (array $value): string => '`'.$value['code'].'` '.$value['label'])->implode(' · ')
                : null,
            isset($field['palette']) ? 'Paleta `'.$field['palette'].'`' : null,
            isset($field['ref']) ? 'Estructura `'.$field['ref'].'`' : null,
            isset($field['items']) ? 'Lista de `'.$field['items'].'`'.(isset($field['maxItems']) ? ', hasta '.$field['maxItems'] : '') : null,
            $this->standard->fieldDescription($field) ?: null,
        ])->filter()->implode('. ') ?: '—');
    }

    private function cell(string $text): string
    {
        return str_replace('|', '\|', $text);
    }
}
