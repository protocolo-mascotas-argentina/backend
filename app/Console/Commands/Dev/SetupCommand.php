<?php

namespace App\Console\Commands\Dev;

use App\Actions\Setup\ConfigureFrequentlyAskedQuestionsAction;
use Illuminate\Console\Command;

class SetupCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'setup:run';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Setup Site';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $configureFrequentlyAskedQuestionsAction = resolve(ConfigureFrequentlyAskedQuestionsAction::class);

        $configureFrequentlyAskedQuestionsAction();
    }
}
