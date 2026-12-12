<?php

namespace App\Console\Commands\Support;

use App\Actions\GenerateThumbnail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class GenerateThumbnails extends Command
{
    protected $signature = 'thumbnails:generate';

    protected $description = 'Generate a thumbnail for the first .jpg file in each directory and optimize it';

    protected $generateThumbnail;

    public function __construct(GenerateThumbnail $generateThumbnail)
    {
        parent::__construct();
        $this->generateThumbnail = $generateThumbnail;
    }

    public function handle()
    {
        $baseDirectory = 'public/uploads/';

        // Fetch all directories inside the base path
        $directories = Storage::directories($baseDirectory);

        foreach ($directories as $directory) {
            $this->info("Processing directory: $directory");

            // Call the action class to generate a thumbnail
            if ($this->generateThumbnail->execute($directory)) {
                $this->info("Thumbnail generated successfully in $directory");
            } else {
                $this->info("No JPG files found in $directory");
            }
        }

        $this->info('Thumbnails generation completed!');
    }
}
