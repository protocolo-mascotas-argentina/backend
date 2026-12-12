<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * A fresh clone copies .env.example: its locale must have every translation
 * file, or pages show raw keys such as "donations.title".
 */
#[CoversNothing]
class EnvExampleLocaleTest extends TestCase
{
    public function test_the_example_locale_has_every_translation_file(): void
    {
        $root = dirname(__DIR__, 2);
        preg_match('/^APP_LOCALE="?([^"\n]+)"?$/m', (string) file_get_contents($root.'/.env.example'), $match);
        $locale = $match[1] ?? null;

        $this->assertNotNull($locale, '.env.example sets no APP_LOCALE.');
        $this->assertFileExists("{$root}/lang/{$locale}.json");

        foreach (glob($root.'/lang/es/*.php') as $file) {
            $this->assertFileExists("{$root}/lang/{$locale}/".basename($file));
        }
    }
}
