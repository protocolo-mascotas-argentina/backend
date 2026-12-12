<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Laravel\Socialite\SocialiteServiceProvider;

class CheckGoogleOAuthCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'oauth:check';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check Google OAuth configuration and setup';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('🔍 Checking OAuth Configuration...');
        $this->newLine();

        $allGood = true;

        // Google OAuth Checks
        $this->line('📱 <fg=cyan>Google OAuth:</fg=cyan>');

        $googleClientId = config('services.google.client_id');
        if (empty($googleClientId)) {
            $this->error('  ❌ GOOGLE_CLIENT_ID not configured');
            $allGood = false;
        } else {
            $this->info('  ✓ Client ID configured: '.substr($googleClientId, 0, 20).'...');
        }

        $googleClientSecret = config('services.google.client_secret');
        if (empty($googleClientSecret)) {
            $this->error('  ❌ GOOGLE_CLIENT_SECRET not configured');
            $allGood = false;
        } else {
            $this->info('  ✓ Client Secret configured ('.strlen($googleClientSecret).' characters)');
        }

        $googleRedirectUri = config('services.google.redirect');
        $this->info('  ✓ Redirect URI: '.url($googleRedirectUri));

        $this->newLine();

        // Check Socialite installation
        if (class_exists(SocialiteServiceProvider::class)) {
            $this->info('✓ Laravel Socialite is installed');
        } else {
            $this->error('❌ Laravel Socialite not found');
            $allGood = false;
        }

        // Check database migration
        $this->line('💾 <fg=green>Database:</fg=green>');
        try {
            $hasGoogleId = Schema::hasColumn('users', 'google_id');
            $hasAvatar = Schema::hasColumn('users', 'avatar');

            if ($hasGoogleId && $hasAvatar) {
                $this->info('  ✓ All columns exist (google_id, avatar)');
            } else {
                $missing = [];
                if (! $hasGoogleId) {
                    $missing[] = 'google_id';
                }
                if (! $hasAvatar) {
                    $missing[] = 'avatar';
                }
                $this->error('  ❌ Missing columns: '.implode(', ', $missing));
                $allGood = false;
            }
        } catch (\Exception $e) {
            $this->error('  ❌ Error checking database: '.$e->getMessage());
            $allGood = false;
        }

        $this->newLine();

        // Check routes
        $this->line('🛣️  <fg=yellow>Routes:</fg=yellow>');
        $hasGoogleRedirect = Route::has('auth.google');
        $hasGoogleCallback = Route::has('auth.google.callback');

        if ($hasGoogleRedirect && $hasGoogleCallback) {
            $this->info('  ✓ Google OAuth routes registered');
        } else {
            $this->error('  ❌ Google OAuth routes not found');
            $allGood = false;
        }

        $this->newLine();

        if ($allGood) {
            $this->info('🎉 All checks passed! OAuth is ready to use.');
            $this->newLine();
            $this->line('Next steps:');
            $this->line('1. Visit: '.url('/login'));
            $this->line('2. Click "Continuar con Google"');
            $this->line('3. Check logs: tail -f storage/logs/laravel.log');
            $this->line('4. Debug endpoint: '.url('/auth/oauth/debug'));
        } else {
            $this->error('⚠️  Some configuration is missing. Please check the errors above.');
            $this->newLine();
            $this->line('See GOOGLE_OAUTH_SETUP.md for setup instructions.');
        }

        return $allGood ? Command::SUCCESS : Command::FAILURE;
    }
}
