<?php

namespace Tests\Feature;

use App\Utils\Csp\MisionMascotaPreset;
use App\Utils\Csp\ViteNonceGenerator;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Csp\AddCspHeaders;
use Tests\TestCase;

#[CoversClass(AddCspHeaders::class)]
#[CoversClass(ViteNonceGenerator::class)]
#[CoversClass(MisionMascotaPreset::class)]
class CspNonceTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config(['csp.enabled' => true, 'csp.enabled_while_hot_reloading' => true]);
    }

    public function test_inline_scripts_carry_the_policy_nonce(): void
    {
        $response = $this->get('/login')->assertOk();

        $policy = (string) $response->headers->get('Content-Security-Policy-Report-Only');
        $this->assertMatchesRegularExpression("/'nonce-([^']+)'/", $policy);
        preg_match("/'nonce-([^']+)'/", $policy, $matches);
        $nonce = $matches[1];

        preg_match_all('/<script\b[^>]*>/i', $response->getContent(), $tags);
        $executable = array_filter($tags[0], fn (string $tag): bool => ! str_contains($tag, 'application/ld+json')
            && ! str_contains($tag, 'text/llms.txt'));

        $this->assertNotEmpty($executable);
        foreach ($executable as $tag) {
            $this->assertStringContainsString('nonce="'.$nonce.'"', $tag);
        }
    }

    public function test_report_only_policy_allows_what_the_site_loads_on_purpose(): void
    {
        $directives = collect(explode(';', $this->reportOnlyPolicy()))
            ->map(fn (string $directive): array => preg_split('/\s+/', trim($directive)))
            ->filter(fn (array $parts): bool => $parts[0] !== '')
            ->mapWithKeys(fn (array $parts): array => [$parts[0] => array_slice($parts, 1)]);

        $this->assertContains("'unsafe-eval'", $directives['script-src']);
        $this->assertContains('https://cdn.rollbar.com', $directives['script-src']);
        $this->assertContains('www.gstatic.com/recaptcha/', $directives['script-src']);
        $this->assertContains('*.googletagmanager.com', $directives['script-src']);
        $this->assertContains('rsms.me', $directives['style-src']);
        $this->assertContains('rsms.me', $directives['font-src']);
        $this->assertContains("'unsafe-inline'", $directives['style-src-attr']);
        $this->assertContains('https:', $directives['img-src']);
        $this->assertContains('www.youtube-nocookie.com', $directives['frame-src']);
        $this->assertContains('https://api.rollbar.com', $directives['connect-src']);
        $this->assertNotContains("'unsafe-inline'", $directives['script-src']);
        $this->assertArrayNotHasKey('script-src-attr', $directives->all());
    }

    public function test_font_stylesheet_has_no_inline_event_handler(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('<link rel="stylesheet" href="https://rsms.me/inter/inter.css">', false)
            ->assertDontSee("onload=\"this.media='all'\"", false);
    }

    private function reportOnlyPolicy(): string
    {
        return (string) $this->get('/login')->headers->get('Content-Security-Policy-Report-Only');
    }

    public function test_every_script_tag_in_blade_views_uses_the_nonce(): void
    {
        $missing = [];

        foreach (File::allFiles(resource_path('views')) as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            preg_match_all('/<script\b[^>]*>/i', $file->getContents(), $tags);

            foreach ($tags[0] as $tag) {
                if (str_contains($tag, '@cspNonce') || str_contains($tag, 'application/ld+json') || str_contains($tag, 'text/llms.txt')) {
                    continue;
                }

                $missing[] = $file->getRelativePathname().': '.$tag;
            }
        }

        $this->assertSame([], $missing, "Script tags without @cspNonce:\n".implode("\n", $missing));
    }

    public function test_every_style_block_outside_emails_uses_the_nonce(): void
    {
        $missing = [];

        foreach ($this->bladeViews() as $path => $contents) {
            if (str_starts_with($path, 'emails/') || str_starts_with($path, 'components/emails/') || str_starts_with($path, 'vendor/mail/')) {
                continue;
            }

            preg_match_all('/<style\b[^>]*>/i', $this->withoutBladeComments($contents), $tags);

            foreach ($tags[0] as $tag) {
                if (! str_contains($tag, '@cspNonce')) {
                    $missing[] = $path.': '.$tag;
                }
            }
        }

        $this->assertSame([], $missing, "Style tags without @cspNonce:\n".implode("\n", $missing));
    }

    public function test_no_view_uses_inline_event_handlers_or_javascript_urls(): void
    {
        $offenders = [];

        foreach ($this->bladeViews() as $path => $contents) {
            $contents = $this->withoutBladeComments($contents);

            if (preg_match_all('/\son[a-z]+\s*=\s*["\'\\\\]|href\s*=\s*["\']javascript:/i', $contents, $matches, PREG_OFFSET_CAPTURE)) {
                foreach ($matches[0] as [$match, $offset]) {
                    $offenders[] = $path.':'.(substr_count(substr($contents, 0, $offset), "\n") + 1).' '.trim($match);
                }
            }
        }

        $this->assertSame([], $offenders, "Use data-* behaviours (resources/js/csp-behaviors.js) or Alpine instead:\n".implode("\n", $offenders));
    }

    public function test_sweetalert_is_loaded_without_its_style_injecting_build(): void
    {
        $app = File::get(resource_path('js/app.js'));

        $this->assertStringNotContainsString('sweetalert2.all', $app);
        $this->assertStringContainsString('sweetalert2/dist/sweetalert2.min.css', $app);
    }

    /**
     * @return array<string, string>
     */
    private function bladeViews(): array
    {
        return collect(File::allFiles(resource_path('views')))
            ->filter(fn ($file): bool => str_ends_with($file->getFilename(), '.blade.php'))
            ->mapWithKeys(fn ($file): array => [str_replace('\\', '/', $file->getRelativePathname()) => $file->getContents()])
            ->all();
    }

    private function withoutBladeComments(string $contents): string
    {
        return (string) preg_replace_callback('/\{\{--.*?--\}\}/s', fn (array $match): string => str_repeat("\n", substr_count($match[0], "\n")), $contents);
    }
}
