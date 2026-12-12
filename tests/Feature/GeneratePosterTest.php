<?php

namespace Tests\Feature;

use App\Actions\GeneratePoster;
use App\Enums\PosterTemplate;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(GeneratePoster::class)]
class GeneratePosterTest extends TestCase
{
    use DatabaseTransactions;

    private string $sourcePhoto;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->sourcePhoto = $this->makePortraitPhoto();
    }

    protected function tearDown(): void
    {
        if (file_exists($this->sourcePhoto)) {
            unlink($this->sourcePhoto);
        }
        parent::tearDown();
    }

    public function test_focus_point_only_affects_the_square_poster(): void
    {
        $action = new GeneratePoster;

        $focusTop = $action->execute(
            PosterTemplate::Lost,
            [$this->sourcePhoto],
            ['focus_x' => 0.5, 'focus_y' => 0.0],
        );

        $focusBottom = $action->execute(
            PosterTemplate::Lost,
            [$this->sourcePhoto],
            ['focus_x' => 0.5, 'focus_y' => 1.0],
        );

        $disk = Storage::disk('public');

        $this->assertSame(
            $disk->get($focusTop->vertical_path),
            $disk->get($focusBottom->vertical_path),
            'Vertical poster must ignore the focus point and use default centred positioning.',
        );

        $this->assertNotSame(
            $disk->get($focusTop->square_path),
            $disk->get($focusBottom->square_path),
            'Square poster must apply the focus point when cropping the photo.',
        );
    }

    public function test_square_poster_centres_the_focus_point_in_the_photo_box(): void
    {
        $photo = $this->makeBandedPhoto();

        try {
            $poster = (new GeneratePoster)->execute(
                PosterTemplate::Lost,
                [$photo],
                ['focus_x' => 0.5, 'focus_y' => 0.30],
            );

            $square = Image::decode(Storage::disk('public')->get($poster->square_path));

            // Square photo box: inner border 32px, width 1016, height round(1016 * 0.50).
            $boxCentreX = 32 + (int) (1016 / 2);
            $boxCentreY = 32 + (int) round((int) round(1016 * 0.50) / 2);
            $colour = $square->colorAt($boxCentreX, $boxCentreY);
            $r = $colour->red()->value();
            $g = $colour->green()->value();
            $b = $colour->blue()->value();

            $this->assertGreaterThan($r, $g, 'Focus point should land the green band at the photo box centre.');
            $this->assertGreaterThan($b, $g, 'Focus point should land the green band at the photo box centre.');
        } finally {
            if (file_exists($photo)) {
                unlink($photo);
            }
        }
    }

    /**
     * A tall photo split into a red top half and a blue bottom half, so that
     * crops taken at different vertical focus points produce different output.
     */
    private function makePortraitPhoto(): string
    {
        $image = imagecreatetruecolor(600, 1600);
        $red = imagecolorallocate($image, 255, 0, 0);
        $blue = imagecolorallocate($image, 0, 0, 255);
        imagefilledrectangle($image, 0, 0, 600, 800, $red);
        imagefilledrectangle($image, 0, 800, 600, 1600, $blue);

        $path = tempnam(sys_get_temp_dir(), 'poster').'.jpg';
        imagejpeg($image, $path, 92);
        imagedestroy($image);

        return $path;
    }

    /**
     * A tall red photo with a wide green band centred at 30% of its height,
     * used to assert the focus point is placed at the centre of the crop.
     */
    private function makeBandedPhoto(): string
    {
        $width = 1000;
        $height = 3000;
        $image = imagecreatetruecolor($width, $height);
        $red = imagecolorallocate($image, 220, 30, 30);
        $green = imagecolorallocate($image, 30, 200, 30);
        imagefilledrectangle($image, 0, 0, $width, $height, $red);
        imagefilledrectangle($image, 0, (int) ($height * 0.25), $width, (int) ($height * 0.35), $green);

        $path = tempnam(sys_get_temp_dir(), 'poster').'.jpg';
        imagejpeg($image, $path, 92);
        imagedestroy($image);

        return $path;
    }
}
