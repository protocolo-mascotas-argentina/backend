<?php

namespace Tests\Feature;

use App\Console\Commands\OptimizeUserAvatars;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(OptimizeUserAvatars::class)]
class OptimizeUserAvatarsCommandTest extends TestCase
{
    use DatabaseTransactions;

    public function test_it_generates_a_thumbnail_and_keeps_originals_below_the_threshold(): void
    {
        Storage::fake('public');

        $profile = $this->profileWithAvatar($this->createJpeg(400, 400));
        $media = $profile->getFirstMedia('avatar');
        $originalHash = md5_file($media->getPath());

        $this->artisan('app:optimize-user-avatars', ['--threshold' => 10])
            ->assertExitCode(0);

        $this->assertFileExists($media->getPath('thumb'));
        $this->assertSame($originalHash, md5_file($media->getPath()));
    }

    public function test_it_optimizes_originals_above_the_threshold(): void
    {
        Storage::fake('public');

        $profile = $this->profileWithAvatar($this->createJpeg(1600, 1600));
        $media = $profile->getFirstMedia('avatar');
        $originalSize = filesize($media->getPath());

        $this->artisan('app:optimize-user-avatars', [
            '--threshold' => 0.01,
            '--max-width' => 200,
        ])->assertExitCode(0);

        clearstatcache();

        $this->assertFileExists($media->getPath('thumb'));
        $this->assertLessThan($originalSize, filesize($media->fresh()->getPath()));
        $this->assertSame(200, getimagesize($media->fresh()->getPath())[0]);
    }

    public function test_dry_run_leaves_files_untouched(): void
    {
        Storage::fake('public');

        $profile = $this->profileWithAvatar($this->createJpeg(1600, 1600));
        $media = $profile->getFirstMedia('avatar');
        @unlink($media->getPath('thumb'));
        $originalHash = md5_file($media->getPath());

        $this->artisan('app:optimize-user-avatars', [
            '--threshold' => 0.01,
            '--dry-run' => true,
        ])->assertExitCode(0);

        $this->assertFileDoesNotExist($media->getPath('thumb'));
        $this->assertSame($originalHash, md5_file($media->getPath()));
    }

    public function test_it_only_processes_the_requested_user(): void
    {
        Storage::fake('public');

        $target = $this->profileWithAvatar($this->createJpeg(400, 400));
        $other = $this->profileWithAvatar($this->createJpeg(400, 400));

        @unlink($target->getFirstMedia('avatar')->getPath('thumb'));
        $otherThumb = $other->getFirstMedia('avatar')->getPath('thumb');
        @unlink($otherThumb);

        $this->artisan('app:optimize-user-avatars', ['--user' => $target->user_id])
            ->assertExitCode(0);

        $this->assertFileExists($target->getFirstMedia('avatar')->getPath('thumb'));
        $this->assertFileDoesNotExist($otherThumb);
    }

    public function test_it_reports_when_no_avatars_exist(): void
    {
        Storage::fake('public');

        $this->artisan('app:optimize-user-avatars')
            ->expectsOutput('No user avatars found to process.')
            ->assertExitCode(0);
    }

    protected function profileWithAvatar(string $contents): Profile
    {
        $user = User::factory()->create();

        $profile = Profile::create([
            'user_id' => $user->id,
            'name' => 'Vecina',
            'lastname' => 'Pérez',
        ]);

        $path = tempnam(sys_get_temp_dir(), 'avatar').'.jpg';
        file_put_contents($path, $contents);

        $profile->addMedia($path)->toMediaCollection('avatar');

        return $profile->fresh();
    }

    protected function createJpeg(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);

        for ($x = 0; $x < $width; $x += 4) {
            for ($y = 0; $y < $height; $y += 4) {
                $color = imagecolorallocate($image, ($x * 7) % 255, ($y * 13) % 255, ($x + $y) % 255);
                imagefilledrectangle($image, $x, $y, $x + 3, $y + 3, $color);
            }
        }

        ob_start();
        imagejpeg($image, null, 100);
        $contents = ob_get_clean();
        imagedestroy($image);

        return $contents;
    }
}
