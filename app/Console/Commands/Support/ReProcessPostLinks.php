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

class ReProcessPostLinks extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:re-process-post-links';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reprocess post links';

    /**
     * Execute the console command.
     */
    public function handle(PostLinkService $postLinks)
    {
        $formSubmissions = FormSubmission::all();

        foreach ($formSubmissions as $formSubmission) {
            $this->info("Process FORM TOKEN={$formSubmission->event_id}");

            $links = [];
            $links['Facebook'] = $formSubmission->fromPayload('link_facebook');
            $links['Instagram'] = $formSubmission->fromPayload('link_instagram');
            $links['Otra fuente'] = $formSubmission->fromPayload('link_other');

            $models = [
                FormType::LOST_DOG->value => LostPet::class,
                FormType::FOUND_DOG->value => FoundPet::class,
                FormType::SEEN_DOG->value => SeenPet::class,
            ];

            if (! array_key_exists($formSubmission->type, $models)) {
                $this->error('Not an eligible post type');

                continue;
            }

            $model = $models[$formSubmission->type];
            $post = $model::where('token', $formSubmission->event_id)->first();
            if ($post instanceof $model) {
                foreach ($links as $name => $url) {
                    if (empty($url)) {
                        $this->info('Empty link value');

                        continue;
                    }

                    if ($postLinks->add($post, (string) $url, $name, LinkSource::FORM, $post->user) === null) {
                        $this->warn("Skipped invalid URL {$url}");
                    }
                }
                $this->info("Updated POST {$model} ID={$post->id} LINKS");
            }
        }

        $this->info('Done');
    }
}
