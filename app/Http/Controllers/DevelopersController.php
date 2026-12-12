<?php

namespace App\Http\Controllers;

use App\Services\PublicApi\AgentPetMatch;
use App\Services\Standards\MeidamExchange;
use App\Services\Standards\MeidamPublication;
use App\Services\Standards\MeidamStandard;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class DevelopersController extends Controller
{
    public function __construct(
        private MeidamStandard $standard,
        private MeidamExchange $exchange,
        private MeidamPublication $publication,
    ) {}

    public function index(): View
    {
        $latest = $this->standard->latest();
        $latestExchange = $this->exchange->latest();

        return view('developers.index', [
            'standard' => $latest ? $this->standard->read($latest) : null,
            'exchange' => $latestExchange ? $this->exchange->read($latestExchange) : null,
            'repositoryUrl' => config('biz.meidam.repository_url'),
            'sourceRepositories' => $this->sourceRepositories(),
        ]);
    }

    /**
     * The public repositories of this instance's code, as configured; an empty
     * URL leaves its row out.
     *
     * @return list<array{label: string, url: string, display: string}>
     */
    private function sourceRepositories(): array
    {
        $repositories = [
            'Sitio y servidor' => (string) config('biz.source_code_url'),
            'App para el celular' => (string) config('services.mobile_app.source_url'),
        ];

        return collect($repositories)
            ->filter()
            ->map(fn (string $url, string $label): array => [
                'label' => $label,
                'url' => $url,
                'display' => Str::after($url, '://'),
            ])
            ->values()
            ->all();
    }

    /**
     * robots.txt, rendered so its sitemap and API links name this instance's
     * APP_URL rather than a fixed host.
     */
    public function robots(): Response
    {
        return $this->agentFile('agent-files.robots');
    }

    /**
     * llms.txt (also at /.well-known/llms.txt), with links on this instance's
     * APP_URL rather than a fixed host.
     */
    public function llms(): Response
    {
        return $this->agentFile('agent-files.llms');
    }

    /**
     * Links are built on the configured APP_URL, never the request host, so a
     * visit through www never produces www links (POST bodies are lost on its redirect).
     */
    private function agentFile(string $view): Response
    {
        return response()
            ->view($view, ['baseUrl' => rtrim((string) config('app.url'), '/')])
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    /**
     * How AI agents and chat assistants reach our public data: MCP, the JSON
     * API, OpenAPI and llms.txt. Indexable, unlike the draft standards.
     */
    public function agents(): View
    {
        return view('developers.agents', [
            'mcpUrl' => url('/mcp'),
            'matchEnabled' => AgentPetMatch::enabled(),
            'matchExample' => route('api.v1.pets.match', [
                'kind' => 'lost',
                'species' => 'dog',
                'date' => now()->subDays(2)->toDateString(),
                'province' => 'Buenos Aires',
                'sex' => 'male',
                'size' => 'medium',
                'coat_colors' => 'black,white',
            ]),
            'vocabulary' => AgentPetMatch::vocabulary(),
            'perMinute' => (int) config('biz.agent_search.per_minute'),
            'perDay' => (int) config('biz.agent_search.per_day'),
        ]);
    }

    /**
     * The spec page. Agents asking for Markdown (a `.md` URL, `Accept: text/markdown`
     * or a known AI crawler) get the same document rendered from the frozen version,
     * rather than a conversion of the page with the site around it.
     */
    public function standard(Request $request, ?string $version = null): View|Response
    {
        $version ??= $this->standard->latest();
        $standard = $version ? $this->standard->read($version) : null;

        abort_if($standard === null, 404);

        if ($this->wantsMarkdown($request)) {
            return response($this->publication->standardMarkdown($version))
                ->header('Content-Type', 'text/markdown; charset=UTF-8');
        }

        return view('developers.standard', [
            'standard' => $standard,
            'schemaUrl' => $this->publication->schemaUrl($version),
            'markdownUrl' => route('developers.standard', ['version' => $version]).'.md',
            'examples' => $this->publication->examples($standard),
            'exclusive' => collect($standard['entities'])->mapWithKeys(fn (array $entity): array => [$entity['key'] => $this->standard->exclusiveWith($standard, $entity)]),
            'versions' => $this->standard->versions(),
            'repositoryUrl' => config('biz.meidam.repository_url'),
            'isLatest' => $version === $this->standard->latest(),
        ]);
    }

    public function schema(string $version): JsonResponse
    {
        $schema = $this->publication->schema($version);

        abort_if($schema === null, 404);

        return response()->json($schema, options: JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            ->header('Content-Type', 'application/schema+json');
    }

    /**
     * The exchange protocol page, or its Markdown for agents, rendered from the
     * frozen version with its examples resolved against the data version.
     */
    public function exchange(Request $request, ?string $version = null): View|Response
    {
        $version ??= $this->exchange->latest();
        $protocol = $version ? $this->publication->resolvedExchange($version) : null;

        abort_if($protocol === null, 404);

        if ($this->wantsMarkdown($request)) {
            return response($this->publication->exchangeMarkdown($version))
                ->header('Content-Type', 'text/markdown; charset=UTF-8');
        }

        return view('developers.exchange', [
            'protocol' => $protocol,
            'openApiUrl' => $this->publication->openApiUrl($version),
            'markdownUrl' => route('developers.exchange', ['version' => $version]).'.md',
            'dataUrl' => route('developers.standard', ['version' => $protocol['data_version']]),
            'versions' => $this->exchange->versions(),
            'repositoryUrl' => config('biz.meidam.repository_url'),
            'isLatest' => $version === $this->exchange->latest(),
        ]);
    }

    public function openApi(string $version): JsonResponse
    {
        $openApi = $this->publication->openApi($version);

        abort_if($openApi === null, 404);

        return response()->json($openApi, options: JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private function wantsMarkdown(Request $request): bool
    {
        $detector = app(config('markdown-response.detection.detector'));

        return config('markdown-response.enabled') && $detector($request) !== null;
    }
}
