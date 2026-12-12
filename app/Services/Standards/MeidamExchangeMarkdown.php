<?php

namespace App\Services\Standards;

use InvalidArgumentException;

/**
 * A MEIDAM-AR Intercambio version as plain Markdown: the same frozen document the
 * HTML page shows, for agents and for the people implementing it.
 */
class MeidamExchangeMarkdown
{
    /**
     * @param  array<string, mixed>  $protocol  resolved with {@see MeidamExchange::resolve()}
     */
    public function render(array $protocol, string $openApiUrl, string $dataUrl): string
    {
        $lines = [
            '# '.$protocol['acronym'].' '.$protocol['version'],
            '',
            $protocol['title'].'.',
            '',
            '- Versión: '.$protocol['version'],
            '- Estado: '.($protocol['status'] === 'draft' ? 'Borrador' : 'Publicado'),
            '- Fecha de publicación: '.$protocol['released_at'],
            '- Editor: '.$protocol['publisher'],
            '- Licencia: ['.$protocol['license']['name'].']('.$protocol['license']['url'].')',
            '- Datos: [MEIDAM-AR '.$protocol['data_version'].']('.$dataUrl.')',
            '- Ruta base: `'.$protocol['base_path'].'`',
            '- OpenAPI 3.1: <'.$openApiUrl.'>',
            '',
            '## Propósito',
            '',
            ...collect($protocol['purpose'])->flatMap(fn (string $paragraph): array => [$paragraph, ''])->all(),
            '## Convenciones',
            '',
            ...array_map(fn (array $convention): string => '- **'.$convention['term'].'**: '.$convention['text'], $protocol['conventions']),
            '',
            '## Permisos',
            '',
            ...array_map(fn (array $ability): string => '- `'.$ability['code'].'`: '.$ability['label'], $protocol['abilities']),
            '',
            '## Descubrimiento: `GET '.$protocol['discovery']['path'].'`',
            '',
            $protocol['discovery']['description'],
            '',
            ...$this->table($protocol['discovery']['fields'], withLocation: false),
            ...$this->json($protocol['discovery']['example']),
        ];

        foreach ($protocol['endpoints'] as $endpoint) {
            array_push($lines,
                '## `'.$endpoint['method'].' '.$protocol['base_path'].$endpoint['path'].'` · '.$endpoint['summary'],
                '',
                'Permiso: `'.$endpoint['ability'].'`.'.(($endpoint['optional'] ?? false) ? ' Opcional: quien lo atiende lo anuncia en `capabilities`.' : ''),
                '',
                $endpoint['description'],
                '',
            );

            if ($endpoint['parameters'] ?? []) {
                array_push($lines, '### Parámetros', '', ...$this->table($endpoint['parameters'], withLocation: true));
            }

            if (isset($endpoint['request'])) {
                array_push($lines, '### Solicitud', '', ...isset($endpoint['request']['notes']) ? [$endpoint['request']['notes'], ''] : []);
                array_push($lines, ...$this->json($endpoint['request']['example']));
            }

            array_push($lines, '### Respuesta '.$endpoint['response']['status'], '', ...$this->json($endpoint['response']['example']));
            array_push($lines, 'Errores: '.collect($endpoint['errors'])->map(fn (string $code): string => '`'.$code.'`')->implode(', ').'.', '');
        }

        array_push($lines, '## Errores', '', '| Código | Estado | Título | Detalle |', '| --- | --- | --- | --- |');

        foreach ($protocol['errors'] as $error) {
            $lines[] = '| `'.$error['type'].'` | '.$error['status'].' | '.$error['title'].' | '.$error['text'].' |';
        }

        array_push($lines, '', ...$this->json($protocol['problem_example']));
        array_push($lines, '## Obligaciones', '', ...array_map(fn (string $rule): string => '- '.$rule, $protocol['obligations']));
        $lines[] = '';

        if (isset($protocol['comparison'])) {
            array_push($lines, ...$this->comparison($protocol['comparison']));
        }

        if ($protocol['planned'] ?? []) {
            array_push($lines, '## Previsto', '', ...array_map(fn (string $item): string => '- '.$item, $protocol['planned']));
            $lines[] = '';
        }

        array_push($lines, '## Historial de versiones', '');
        array_push($lines, ...array_map(fn (array $entry): string => '- **'.$entry['version'].'** ('.$entry['date'].'): '.$entry['text'], $protocol['changelog']));

        return implode("\n", $lines)."\n";
    }

    /**
     * The comparison annex: prose blocks, with the criteria, constants,
     * parameters and vectors rendered from their own data where a block asks.
     *
     * @param  array<string, mixed>  $comparison
     * @return list<string>
     */
    private function comparison(array $comparison): array
    {
        $lines = [
            '## Anexo: '.$comparison['title'],
            '',
            'Motor: `'.$comparison['engine'].'`.',
            '',
            ...collect($comparison['intro'])->flatMap(fn (string $paragraph): array => [$paragraph, ''])->all(),
        ];

        foreach ($comparison['sections'] as $section) {
            array_push($lines, '### '.$section['title'], '');

            foreach ($section['blocks'] as $block) {
                array_push($lines, ...$this->comparisonBlock($block, $comparison));
            }
        }

        return $lines;
    }

    /**
     * @param  array<string, mixed>  $block
     * @param  array<string, mixed>  $comparison
     * @return list<string>
     */
    private function comparisonBlock(array $block, array $comparison): array
    {
        $cell = fn (string $text): string => str_replace('|', '\\|', $text);

        return match ($block['type']) {
            'p' => [$block['text'], ''],
            'heading' => ['#### '.$block['text'], ''],
            'list' => [...array_map(fn (string $item): string => '- '.$item, $block['items']), ''],
            'formula' => ['```text', $block['text'], '```', ''],
            'criteria' => [
                '| Criterio | Peso | Campos | Regla | Falta de un lado | En Intercambio |',
                '| --- | --- | --- | --- | --- | --- |',
                ...array_map(fn (array $criterion): string => '| `'.$criterion['key'].'` | '.$criterion['weight'].' | '
                    .collect($criterion['fields'])->map(fn (string $field): string => '`'.$field.'`')->implode(', ').' | '
                    .$cell($criterion['rule']).' | '.$cell($criterion['one_missing']).' | '.($criterion['exchange'] ? 'Sí' : 'No').' |', $comparison['criteria']),
                '',
            ],
            'constants' => [
                '| Constante | Valor | Uso |',
                '| --- | --- | --- |',
                ...array_map(fn (array $constant): string => '| '.$constant['name'].' | '.$constant['value'].' | '.$cell($constant['text']).' |', $comparison['constants']),
                '',
            ],
            'parameters' => [
                '| Parámetro | Nombre | Por defecto | Uso |',
                '| --- | --- | --- | --- |',
                ...array_map(fn (array $parameter): string => '| '.$parameter['name'].' | '.$parameter['label'].' | '.$parameter['default'].' | '.$cell($parameter['text']).' |', $comparison['parameters']),
                '',
            ],
            'vectors' => collect($comparison['vectors'])->flatMap(fn (array $vector): array => [
                '#### '.$vector['title'].' (`'.$vector['key'].'`)',
                '',
                $vector['text'],
                '',
                'Momento: `'.$vector['at'].'`.',
                '',
                ...$this->json(['left' => $vector['left'], 'right' => $vector['right']]),
                ...$this->json($vector['expected']),
            ])->all(),
            default => throw new InvalidArgumentException("Unknown comparison block {$block['type']}."),
        };
    }

    /**
     * @param  list<array<string, mixed>>  $fields
     * @return list<string>
     */
    private function table(array $fields, bool $withLocation): array
    {
        $lines = $withLocation
            ? ['| Nombre | Dónde | Tipo | Descripción |', '| --- | --- | --- | --- |']
            : ['| Campo | Tipo | Descripción |', '| --- | --- | --- |'];

        foreach ($fields as $field) {
            $description = collect([
                $field['label'],
                isset($field['values']) ? 'Valores: '.collect($field['values'])->map(fn (string $value): string => '`'.$value.'`')->implode(', ') : null,
                $field['notes'] ?? null,
            ])->filter()->implode('. ');

            $lines[] = '| '.implode(' | ', array_filter([
                '`'.$field['name'].'`'.(($field['required'] ?? false) ? ' **requerido**' : ''),
                $withLocation ? $field['in'] : null,
                $field['type'],
                str_replace('|', '\|', $description),
            ], fn (?string $cell): bool => $cell !== null)).' |';
        }

        $lines[] = '';

        return $lines;
    }

    /**
     * @return list<string>
     */
    private function json(mixed $value): array
    {
        return ['```json', json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), '```', ''];
    }
}
