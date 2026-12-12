<?php

namespace App\Services\Standards;

use App\Traits\ReadsFrozenVersions;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * MEIDAM-AR Intercambio, the protocol platforms use to share MEIDAM-AR cases.
 *
 * Like the data standard, every released version is a frozen JSON file. Its
 * examples point at the data standard's own frozen examples (`@example:lost_pet`)
 * and its schemas at the data JSON Schema (`@data`), so the protocol can't show a
 * document the data version it targets would reject.
 */
class MeidamExchange
{
    use ReadsFrozenVersions;

    public function __construct(private MeidamStandard $standard) {}

    /**
     * The protocol with every placeholder resolved against its data version, and
     * each error carrying its problem type.
     *
     * @param  array<string, mixed>  $protocol
     * @return array<string, mixed>
     */
    public function resolve(array $protocol, string $dataSchemaUrl): array
    {
        $data = $this->standard->read($protocol['data_version']);

        abort_if($data === null, 500, 'MEIDAM-AR '.$protocol['data_version'].' is not released.');

        $documents = collect($this->standard->examples($data))->pluck('document', 'key');

        $protocol['errors'] = array_map(fn (array $error): array => [...$error, 'type' => $this->problemType($error['code'])], $protocol['errors']);

        return $this->replace($protocol, function (string $value) use ($documents, $dataSchemaUrl): mixed {
            if ($value === '@data' || str_starts_with($value, '@data#')) {
                return $dataSchemaUrl.Str::after($value, '@data');
            }

            if (! preg_match('/^@(example|example-without-photos|origin|photos):(\w+)$/', $value, $match)) {
                return $value;
            }

            $document = $documents->get($match[2]);

            abort_if($document === null, 500, "Unknown MEIDAM-AR example {$match[2]}.");

            return match ($match[1]) {
                'example' => $document,
                'example-without-photos' => Arr::except($document, 'pet.photos'),
                'origin' => $document[$match[2]]['origin'],
                'photos' => $document['pet']['photos'],
            };
        });
    }

    /**
     * An OpenAPI 3.1 description of a resolved protocol version.
     *
     * @param  array<string, mixed>  $protocol
     * @return array<string, mixed>
     */
    public function openApi(array $protocol): array
    {
        $paths = [
            $protocol['discovery']['path'] => [
                'servers' => [['url' => 'https://{host}', 'variables' => ['host' => ['default' => $protocol['discovery']['example']['publisher']]]]],
                'get' => [
                    'operationId' => 'discovery',
                    'summary' => 'Descubrimiento',
                    'description' => $protocol['discovery']['description'],
                    'security' => [],
                    'responses' => [
                        '200' => $this->content('Descubrimiento', 'application/json', 'Discovery', $protocol['discovery']['example']),
                    ],
                ],
            ],
        ];

        foreach ($protocol['endpoints'] as $endpoint) {
            $paths[$endpoint['path']][strtolower($endpoint['method'])] = $this->operation($protocol, $endpoint);
        }

        return [
            'openapi' => '3.1.0',
            'jsonSchemaDialect' => 'https://json-schema.org/draft/2020-12/schema',
            'info' => [
                'title' => $protocol['acronym'],
                'version' => $protocol['version'],
                'summary' => $protocol['title'],
                'description' => implode("\n\n", $protocol['purpose']),
                'license' => ['name' => $protocol['license']['name'], 'url' => $protocol['license']['url']],
            ],
            'servers' => [[
                'url' => 'https://{host}'.$protocol['base_path'],
                'variables' => ['host' => ['default' => $protocol['discovery']['example']['publisher']]],
            ]],
            'security' => [['bearer' => []]],
            'paths' => $paths,
            'components' => [
                'securitySchemes' => [
                    'bearer' => ['type' => 'http', 'scheme' => 'bearer', 'description' => 'Clave emitida por la plataforma que atiende. Permisos: '.collect($protocol['abilities'])->pluck('code')->implode(', ').'.'],
                ],
                'schemas' => $protocol['schemas'],
            ],
        ];
    }

    /**
     * The RFC 9457 type URI of an error code.
     */
    public function problemType(string $code): string
    {
        return 'urn:meidam-ar:problem:'.$code;
    }

    /**
     * @param  array<string, mixed>  $protocol
     * @param  array<string, mixed>  $endpoint
     * @return array<string, mixed>
     */
    private function operation(array $protocol, array $endpoint): array
    {
        $operation = [
            'operationId' => $endpoint['key'],
            'summary' => $endpoint['summary'],
            'description' => $endpoint['description'],
            'x-meidam-ability' => $endpoint['ability'],
            ...(($endpoint['optional'] ?? false) ? ['x-meidam-optional' => true] : []),
        ];

        if ($endpoint['parameters'] ?? []) {
            $operation['parameters'] = array_map(fn (array $parameter): array => array_filter([
                'name' => $parameter['name'],
                'in' => $parameter['in'],
                'required' => $parameter['required'] ?? false,
                'description' => trim($parameter['label'].'. '.($parameter['notes'] ?? '')),
                'schema' => array_filter(['type' => $parameter['type'], 'enum' => $parameter['values'] ?? null]),
            ], fn (mixed $value): bool => $value !== null), $endpoint['parameters']);
        }

        if (isset($endpoint['request'])) {
            $operation['requestBody'] = [
                'required' => true,
                ...$this->content($endpoint['request']['notes'] ?? $endpoint['summary'], 'application/json', $endpoint['request']['schema'], $endpoint['request']['example']),
            ];
        }

        $operation['responses'] = [
            (string) $endpoint['response']['status'] => $this->content($endpoint['summary'], 'application/json', $endpoint['response']['schema'], $endpoint['response']['example']),
        ];

        $errors = collect($protocol['errors'])->whereIn('code', $endpoint['errors'])->groupBy('status');

        foreach ($errors as $status => $problems) {
            $operation['responses'][(string) $status] = [
                'description' => $problems->map(fn (array $problem): string => $problem['type'].': '.$problem['title'])->implode('; '),
                'content' => ['application/problem+json' => ['schema' => ['$ref' => '#/components/schemas/Problem']]],
            ];
        }

        return $operation;
    }

    /**
     * @return array{description: string, content: array<string, array{schema: array{'$ref': string}, example: mixed}>}
     */
    private function content(string $description, string $type, string $schema, mixed $example): array
    {
        return [
            'description' => $description,
            'content' => [$type => ['schema' => ['$ref' => '#/components/schemas/'.$schema], 'example' => $example]],
        ];
    }

    /**
     * @param  array<mixed>  $value
     * @return array<mixed>
     */
    private function replace(array $value, callable $resolve): array
    {
        return array_map(fn (mixed $item): mixed => match (true) {
            is_array($item) => $this->replace($item, $resolve),
            is_string($item) => $resolve($item),
            default => $item,
        }, $value);
    }

    protected function directory(): string
    {
        return config('biz.meidam.path').'/exchange';
    }
}
