<?php

namespace App\Console\Commands\Support;

use App\Services\Reprocess\FormReprocessor;
use Illuminate\Console\Command;

class ReProcessPostUser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:re-process-post-user';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reprocess post user';

    /**
     * Execute the console command.
     */
    public function handle(FormReprocessor $formReprocessor)
    {
        $formReprocessor->process(function ($formSubmission, $post) {
            $userId = $formSubmission->user_id;
            if (is_null($post->user_id) && ! is_null($userId)) {
                $post->user_id = $userId;
                $post->save();
                logger()->info("Re-processed Post USER ID USER_ID='{$userId}' TOKEN='{$post->token}'");
            }
        });

        $this->info('Done');
    }
}
