<?php

namespace App\Console\Commands\Support;

use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Services\Links\PostLinkService;
use App\Utils\Enums\FormType;
use App\Utils\Enums\LinkSource;
use Illuminate\Console\Command;

class AddPostLink extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:add-post-link {token} {type} {url}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Add post link';

    /**
     * Execute the console command.
     */
    public function handle(PostLinkService $postLinks)
    {
        $token = $this->argument('token');
        $type = $this->argument('type');
        $url = $this->argument('url');

        $formSubmission = FormSubmission::where('event_id', $token)->first();

        $this->info("Process FORM TOKEN={$formSubmission->event_id}");

        $models = [
            FormType::LOST_DOG->value => LostPet::class,
            FormType::FOUND_DOG->value => FoundPet::class,
            FormType::SEEN_DOG->value => SeenPet::class,
        ];

        if (empty($url)) {
            $this->error('Empty URL');

            return;
        }

        if (! array_key_exists($formSubmission->type, $models)) {
            $this->error('Invalid form submission type');

            return;
        }

        $model = $models[$formSubmission->type];
        $post = $model::where('token', $formSubmission->event_id)->first();
        if ($post instanceof $model) {

            $link = $postLinks->add($post, $url, $type, LinkSource::STAFF);

            if ($link === null) {
                $this->error("Invalid URL {$url}");

                return;
            }

            $this->info("Updated POST {$model} ID={$post->id} LINK={$link->id} STATUS={$link->status->label()}");
        }

        $this->info('Done');
    }
}
