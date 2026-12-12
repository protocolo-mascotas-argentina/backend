<?php

namespace App\Console\Commands;

use App\Services\Geoip\GeoipService;
use GeoIp2\Database\Reader;
use Illuminate\Console\Command;

class VerifyGeoipDatabase extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'geoip:verify';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Verify the GeoIP database installation and configuration';

    public function __construct(
        protected GeoipService $geoipService
    ) {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('🔍 Verifying GeoIP Configuration...');
        $this->newLine();

        // Check if feature is enabled
        $enabled = config('geoip.enabled');
        $this->displayStatus('Feature Enabled', $enabled, $enabled ? 'Enabled' : 'Disabled');

        // Check database file existence
        $databasePath = config('geoip.database_path');
        $this->info("📁 Database Path: {$databasePath}");

        if (! file_exists($databasePath)) {
            $this->error('✗ GeoIP database file not found!');
            $this->newLine();
            $this->warn('Please download the GeoLite2-Country database from MaxMind:');
            $this->line('https://www.maxmind.com/en/geolite2/signup');
            $this->newLine();
            $this->line('See documentation: /docs/geoip-setup.md');

            return Command::FAILURE;
        }

        $this->info('✓ GeoIP database found');

        // Check database metadata
        try {
            $reader = new Reader($databasePath);
            $metadata = $reader->metadata();

            $this->info('✓ Database is readable');
            $this->line('  - Build Date: '.\Carbon\Carbon::createFromTimestamp($metadata->buildEpoch)->format('Y-m-d'));
            $this->line('  - Type: '.$metadata->databaseType);
            $this->line('  - Binary Format: '.$metadata->binaryFormatMajorVersion.'.'.$metadata->binaryFormatMinorVersion);
        } catch (\Exception $e) {
            $this->error('✗ Failed to read database: '.$e->getMessage());

            return Command::FAILURE;
        }

        // Test lookup on known IP
        $this->newLine();
        $this->info('🧪 Testing lookup with known IP (8.8.8.8)...');

        $testCountry = $this->geoipService->getCountryCode('8.8.8.8');

        if ($testCountry) {
            $this->info("✓ Test lookup successful: {$testCountry} (United States)");
        } else {
            $this->error('✗ Test lookup failed');

            return Command::FAILURE;
        }

        // Display configuration summary
        $this->newLine();
        $this->info('⚙️  Configuration Summary:');

        $allowedCountries = config('geoip.allowed_countries', []);
        $this->line('  - Allowed Countries: '.implode(', ', $allowedCountries));
        $this->displayStatus('  - Cache Enabled', config('geoip.cache_enabled'), config('geoip.cache_enabled') ? 'Yes' : 'No');
        $this->line('  - Cache Duration: '.config('geoip.cache_duration').' seconds');
        $this->displayStatus('  - Fail Open', config('geoip.fail_open'), config('geoip.fail_open') ? 'Yes' : 'No');
        $this->displayStatus('  - Testing Mode', config('geoip.testing_mode'), config('geoip.testing_mode') ? 'Enabled' : 'Disabled');

        $bypassIps = config('geoip.bypass_ips', []);
        if (! empty($bypassIps)) {
            $this->line('  - Bypass IPs: '.implode(', ', $bypassIps));
        }

        $this->newLine();
        $this->info('✅ GeoIP verification complete! Everything looks good.');

        return Command::SUCCESS;
    }

    /**
     * Display a status line with color coding.
     */
    protected function displayStatus(string $label, bool $condition, string $value): void
    {
        $status = $condition ? "<fg=green>{$value}</>" : "<fg=yellow>{$value}</>";
        $this->line("{$label}: {$status}");
    }
}
