<?php

namespace App\Console\Commands;

use App\Services\Geoip\GeoipService;
use GeoIp2\Database\Reader;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class UpdateGeoipDatabase extends Command
{
    protected $signature = 'geoip:update {--force : Force update even if recent}';

    protected $description = 'Update the GeoIP database from MaxMind';

    protected string $storageDir;

    protected string $databasePath;

    public function __construct(
        protected GeoipService $geoipService
    ) {
        parent::__construct();

        $this->storageDir = storage_path('app/geoip');
        $this->databasePath = config('geoip.database_path');
    }

    public function handle(): int
    {
        $this->info('🔄 Starting GeoIP database update...');
        $this->newLine();

        // Check if updates are enabled
        if (! config('geoip.update.enabled')) {
            $this->warn('GeoIP updates are disabled in configuration.');

            return Command::FAILURE;
        }

        // Validate MaxMind credentials
        if (! $this->validateCredentials()) {
            return Command::FAILURE;
        }

        // Check if update is needed (unless forced)
        if (! $this->option('force') && ! $this->isUpdateNeeded()) {
            $this->info('✓ Database is up to date (updated within last 7 days).');
            $this->line('Use --force to update anyway.');

            return Command::SUCCESS;
        }

        try {
            // Step 1: Backup current database
            if (! $this->backupCurrentDatabase()) {
                return Command::FAILURE;
            }

            // Step 2: Download new database
            $downloadedFile = $this->downloadDatabase();
            if (! $downloadedFile) {
                $this->restoreBackup();

                return Command::FAILURE;
            }

            // Step 3: Extract and verify
            if (! $this->extractAndVerify($downloadedFile)) {
                $this->restoreBackup();

                return Command::FAILURE;
            }

            // Step 4: Clear cache
            $this->clearGeoipCache();

            // Step 5: Cleanup
            $this->cleanup($downloadedFile);
            $this->cleanupOldBackups();

            $this->newLine();
            $this->info('✅ GeoIP database updated successfully!');

            // Log successful update
            Log::info('GeoIP database updated successfully');

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error('Update failed: '.$e->getMessage());
            Log::error('GeoIP database update failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $this->restoreBackup();

            return Command::FAILURE;
        }
    }

    protected function validateCredentials(): bool
    {
        $accountId = config('geoip.maxmind_account_id');
        $licenseKey = config('geoip.maxmind_license_key');

        if (empty($accountId) || empty($licenseKey)) {
            $this->error('✗ MaxMind credentials not configured');
            $this->newLine();
            $this->line('Please set the following in your .env file:');
            $this->line('MAXMIND_ACCOUNT_ID=your_account_id');
            $this->line('MAXMIND_LICENSE_KEY=your_license_key');
            $this->newLine();
            $this->line('Get your credentials from: https://www.maxmind.com/en/account/login');

            return false;
        }

        return true;
    }

    protected function isUpdateNeeded(): bool
    {
        if (! file_exists($this->databasePath)) {
            return true;
        }

        // Check file age
        $fileAge = time() - filemtime($this->databasePath);
        $sevenDays = 7 * 24 * 60 * 60;

        return $fileAge > $sevenDays;
    }

    protected function backupCurrentDatabase(): bool
    {
        if (! config('geoip.update.backup_enabled')) {
            return true;
        }

        if (! file_exists($this->databasePath)) {
            $this->line('No existing database to backup');

            return true;
        }

        $this->info('📦 Creating backup of current database...');

        $backupPath = $this->storageDir.'/GeoLite2-Country.mmdb.backup.'.date('Y-m-d_H-i-s');

        if (! copy($this->databasePath, $backupPath)) {
            $this->error('✗ Failed to create backup');

            return false;
        }

        $this->info('✓ Backup created: '.basename($backupPath));

        return true;
    }

    protected function downloadDatabase(): ?string
    {
        $this->info('⬇️  Downloading database from MaxMind...');

        $url = $this->buildDownloadUrl();

        try {
            $response = Http::timeout(300)
                ->withBasicAuth(
                    config('geoip.maxmind_account_id'),
                    config('geoip.maxmind_license_key')
                )
                ->get($url);

            if (! $response->successful()) {
                $this->error('✗ Download failed: HTTP '.$response->status());

                if ($response->status() === 401) {
                    $this->error('Invalid MaxMind credentials');
                }

                return null;
            }

            // Save to temporary file
            $tempFile = $this->storageDir.'/GeoLite2-Country.tar.gz.tmp';
            file_put_contents($tempFile, $response->body());

            $size = filesize($tempFile);
            $this->info('✓ Downloaded '.number_format($size / 1024 / 1024, 2).' MB');

            return $tempFile;
        } catch (\Exception $e) {
            $this->error('✗ Download failed: '.$e->getMessage());

            return null;
        }
    }

    protected function buildDownloadUrl(): string
    {
        $baseUrl = config('geoip.update.download_url');
        $editionId = config('geoip.update.edition_id');
        $licenseKey = config('geoip.maxmind_license_key');

        return "{$baseUrl}?edition_id={$editionId}&license_key={$licenseKey}&suffix=tar.gz";
    }

    protected function extractAndVerify(string $tarFile): bool
    {
        $this->info('📂 Extracting database...');

        try {
            // Extract tar.gz file
            $phar = new \PharData($tarFile);
            $phar->extractTo($this->storageDir, null, true);

            // Find the .mmdb file in the extracted directory
            $extractedDir = $this->findExtractedDirectory();

            if (! $extractedDir) {
                $this->error('✗ Could not find extracted database');

                return false;
            }

            $mmdbFile = $extractedDir.'/GeoLite2-Country.mmdb';

            if (! file_exists($mmdbFile)) {
                $this->error('✗ Database file not found in archive');

                return false;
            }

            $this->info('✓ Database extracted');

            // Verify the database
            $this->info('🔍 Verifying database...');

            try {
                $reader = new Reader($mmdbFile);
                $metadata = $reader->metadata();

                $this->line('  - Type: '.$metadata->databaseType);
                $this->line('  - Build: '.\Carbon\Carbon::createFromTimestamp($metadata->buildEpoch)->format('Y-m-d'));

                // Test lookup
                $testResult = $reader->country('8.8.8.8');
                if ($testResult->country->isoCode !== 'US') {
                    throw new \Exception('Database verification failed: unexpected test result');
                }

                $this->info('✓ Database verified');
            } catch (\Exception $e) {
                $this->error('✗ Database verification failed: '.$e->getMessage());

                return false;
            }

            // Move to final location
            if (! rename($mmdbFile, $this->databasePath)) {
                $this->error('✗ Failed to move database to final location');

                return false;
            }

            $this->info('✓ Database installed');

            // Cleanup extracted directory
            $this->deleteDirectory($extractedDir);

            return true;
        } catch (\Exception $e) {
            $this->error('✗ Extraction failed: '.$e->getMessage());

            return false;
        }
    }

    protected function findExtractedDirectory(): ?string
    {
        $files = glob($this->storageDir.'/GeoLite2-Country_*');

        if (empty($files)) {
            return null;
        }

        return $files[0];
    }

    protected function restoreBackup(): void
    {
        if (! config('geoip.update.backup_enabled')) {
            return;
        }

        $this->warn('⚠️  Attempting to restore from backup...');

        $backups = glob($this->storageDir.'/GeoLite2-Country.mmdb.backup.*');

        if (empty($backups)) {
            $this->error('✗ No backup found to restore');

            return;
        }

        // Get most recent backup
        rsort($backups);
        $latestBackup = $backups[0];

        if (copy($latestBackup, $this->databasePath)) {
            $this->info('✓ Backup restored successfully');
        } else {
            $this->error('✗ Failed to restore backup');
        }
    }

    protected function clearGeoipCache(): void
    {
        $this->info('🗑️  Clearing GeoIP cache...');

        try {
            $prefix = config('geoip.cache_prefix', 'geoip:');

            // Clear all cache entries starting with the prefix
            Cache::flush();

            $this->info('✓ Cache cleared');
        } catch (\Exception $e) {
            $this->warn('Could not clear cache: '.$e->getMessage());
        }
    }

    protected function cleanup(string $downloadedFile): void
    {
        if (file_exists($downloadedFile)) {
            unlink($downloadedFile);
        }
    }

    protected function cleanupOldBackups(): void
    {
        $maxBackups = config('geoip.update.max_backups', 3);
        $backups = glob($this->storageDir.'/GeoLite2-Country.mmdb.backup.*');

        if (count($backups) <= $maxBackups) {
            return;
        }

        // Sort by date (oldest first)
        sort($backups);

        // Remove oldest backups
        $toRemove = count($backups) - $maxBackups;

        for ($i = 0; $i < $toRemove; $i++) {
            if (file_exists($backups[$i])) {
                unlink($backups[$i]);
            }
        }

        $this->line("Cleaned up {$toRemove} old backup(s)");
    }

    protected function deleteDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        $files = array_diff(scandir($dir), ['.', '..']);

        foreach ($files as $file) {
            $path = $dir.'/'.$file;

            is_dir($path) ? $this->deleteDirectory($path) : unlink($path);
        }

        rmdir($dir);
    }
}
