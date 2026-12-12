<?php

namespace App\Services\Standards;

use Illuminate\Support\Facades\URL;

/**
 * What gets published from the MEIDAM-AR frozen versions: the JSON Schema and
 * Markdown of each data version, the OpenAPI and Markdown of each exchange
 * version. The developers pages serve them and app:export-meidam-standard
 * writes them into the spec repository's dist folder, so both stay the same
 * bytes: MeidamPublicationTest fails when they drift apart.
 */
class MeidamPublication
{
    private const int JSON_FLAGS = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;

    public function __construct(
        private MeidamStandard $standard,
        private MeidamMarkdown $markdown,
        private MeidamExchange $exchange,
        private MeidamExchangeMarkdown $exchangeMarkdown,
    ) {}

    public function schemaUrl(string $version): string
    {
        return route('developers.standard.schema', ['version' => $version]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function schema(string $version): ?array
    {
        $standard = $this->standard->read($version);

        return $standard === null ? null : $this->standard->jsonSchema($standard, $this->schemaUrl($version));
    }

    /**
     * Each example document of a version, stamped with its schema URL.
     *
     * @param  array<string, mixed>  $standard
     * @return list<array{label: ?string, json: string}>
     */
    public function examples(array $standard): array
    {
        $schemaUrl = $this->schemaUrl($standard['version']);

        return array_map(fn (array $example): array => [
            'label' => $example['label'],
            'json' => json_encode(['$schema' => $schemaUrl, ...$example['document']], self::JSON_FLAGS),
        ], $this->standard->examples($standard));
    }

    public function standardMarkdown(string $version): ?string
    {
        $standard = $this->standard->read($version);

        return $standard === null ? null : $this->markdown->render($standard, $this->schemaUrl($version), $this->examples($standard));
    }

    /**
     * An exchange version with its examples resolved against its data version.
     *
     * @return array<string, mixed>|null
     */
    public function resolvedExchange(string $version): ?array
    {
        $protocol = $this->exchange->read($version);

        return $protocol === null ? null : $this->exchange->resolve($protocol, $this->schemaUrl($protocol['data_version']));
    }

    public function openApiUrl(string $version): string
    {
        return route('developers.exchange.openapi', ['version' => $version]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function openApi(string $version): ?array
    {
        $protocol = $this->resolvedExchange($version);

        return $protocol === null ? null : $this->exchange->openApi($protocol);
    }

    public function exchangeMarkdown(string $version): ?string
    {
        $protocol = $this->resolvedExchange($version);

        return $protocol === null ? null : $this->exchangeMarkdown->render(
            $protocol,
            $this->openApiUrl($version),
            route('developers.standard', ['version' => $protocol['data_version']]),
        );
    }

    /**
     * @param  array<string, mixed>  $document
     */
    public function encode(array $document): string
    {
        return json_encode($document, self::JSON_FLAGS);
    }

    /**
     * Every published file of every version, keyed by its path inside the spec
     * repository's dist folder, with URLs on the canonical domain rather than
     * whichever one this app runs on.
     *
     * @return array<string, string>
     */
    public function files(): array
    {
        $canonical = config('biz.meidam.canonical_url');
        URL::forceRootUrl($canonical);
        URL::forceScheme(parse_url($canonical, PHP_URL_SCHEME));

        try {
            $files = [];

            foreach ($this->standard->versions() as $version) {
                $files["standard/{$version}/pet.schema.json"] = $this->encode($this->schema($version))."\n";
                $files["standard/{$version}/README.md"] = $this->standardMarkdown($version);
            }

            foreach ($this->exchange->versions() as $version) {
                $files["exchange/{$version}/openapi.json"] = $this->encode($this->openApi($version))."\n";
                $files["exchange/{$version}/README.md"] = $this->exchangeMarkdown($version);
            }

            return $files;
        } finally {
            URL::forceRootUrl(null);
            URL::forceScheme(null);
        }
    }
}
