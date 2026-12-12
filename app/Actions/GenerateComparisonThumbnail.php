<?php

namespace App\Actions;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use Exception;
use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Laravel\Facades\Image;

/**
 * The picture of a coincidence: the lost pet and the found one in the same
 * frame, so a link shared with a family or with whoever has the pet in transit
 * already says "these two might be the same animal" before anyone clicks it.
 *
 * A single photo would be read as one more post; two photos facing each other,
 * with a "VS" between them, are read as a comparison. The engine's score is
 * deliberately absent: a number on a preview reads as a verdict, and the
 * photos are what the viewer is being asked to judge.
 *
 * It is square because that is the shape that survives everywhere it is shown:
 * a chat preview, a link card and the page itself all crop it the same way.
 * The photos carry the message, so the only words on it are which side is which
 * and how alike they are — everything else is on the page the link opens.
 */
class GenerateComparisonThumbnail
{
    private const CANVAS_SIZE = 1080;

    private const GUTTER = 12;

    private const LABEL_HEIGHT = 76;

    private const BACKGROUND = '#0f172a';

    private const LOST_COLOR = '#dc2626';

    private const FOUND_COLOR = '#059669';

    private const SEEN_COLOR = '#d97706';

    private string $fontBoldPath;

    public function __construct()
    {
        $this->fontBoldPath = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf');
    }

    /**
     * A sighting (MMA) gets the same frame as a found pet (MMS), with its own
     * colour and label: the animal was seen, not taken in.
     */
    public function execute(PetComparison|PetSightseeing $pair): ImageInterface
    {
        $canvas = Image::createImage(self::CANVAS_SIZE, self::CANVAS_SIZE)->fill(self::BACKGROUND);

        $panelWidth = (int) ((self::CANVAS_SIZE - self::GUTTER) / 2);

        $this->addPanel($canvas, $pair->lostPet, 0, $panelWidth, 'BUSCADO', self::LOST_COLOR, 'left');

        if ($pair instanceof PetSightseeing) {
            $this->addPanel($canvas, $pair->seenPet, self::CANVAS_SIZE - $panelWidth, $panelWidth, 'AVISTADO', self::SEEN_COLOR, 'right');
        } else {
            $this->addPanel($canvas, $pair->foundPet, self::CANVAS_SIZE - $panelWidth, $panelWidth, 'EN TRÁNSITO', self::FOUND_COLOR, 'right');
        }

        $this->addVersusBadge($canvas);

        return $canvas;
    }

    /**
     * One side of the duel: the photo over the full height, a colour band
     * naming the side so the pair cannot be misread as two lost pets, and the
     * pet's own MMN reference in the outer corner, which is what people quote
     * back to us on WhatsApp or over the phone.
     */
    private function addPanel(
        ImageInterface $canvas,
        LostPet|FoundPet|SeenPet|null $post,
        int $x,
        int $width,
        string $label,
        string $color,
        string $corner
    ): void {
        $photoPath = $this->photoPath($post);

        if ($photoPath !== null) {
            try {
                $photo = Image::decodePath($photoPath)->cover($width, self::CANVAS_SIZE);
                $canvas->insert($photo, $x, 0);
            } catch (Exception $e) {
                logger()->error("Comparison thumbnail could not read a photo: {$e->getMessage()}", [
                    'path' => $photoPath,
                ]);
                $photoPath = null;
            }
        }

        if ($photoPath === null) {
            $canvas->drawRectangle(function ($draw) use ($x, $width) {
                $draw->at($x, 0);
                $draw->size($width, self::CANVAS_SIZE);
                $draw->background('#1e293b');
            });

            $canvas->text('Sin foto', $x + (int) ($width / 2), (int) (self::CANVAS_SIZE / 2), function ($font) {
                $font->file($this->fontBoldPath);
                $font->size(38);
                $font->color('#64748b');
                $font->align('center', 'center');
            });
        }

        $bandY = self::CANVAS_SIZE - self::LABEL_HEIGHT;

        $canvas->drawRectangle(function ($draw) use ($x, $bandY, $width, $color) {
            $draw->at($x, $bandY);
            $draw->size($width, self::LABEL_HEIGHT);
            $draw->background($color);
        });

        $canvas->text($label, $x + (int) ($width / 2), $bandY + (int) (self::LABEL_HEIGHT / 2), function ($font) {
            $font->file($this->fontBoldPath);
            $font->size(38);
            $font->color('#ffffff');
            $font->align('center', 'center');
        });

        $this->addCornerReference($canvas, $post, $x, $width, $corner);
    }

    /**
     * The reference, small and shadowed so it stays readable over a photo of
     * any colour without stealing the frame from the pet.
     */
    private function addCornerReference(
        ImageInterface $canvas,
        LostPet|FoundPet|SeenPet|null $post,
        int $x,
        int $width,
        string $corner
    ): void {
        $reference = $post?->petable?->reference();

        if ($reference === null || $reference === '') {
            return;
        }

        $textX = $corner === 'left' ? $x + 28 : $x + $width - 28;
        $textY = 44;

        foreach ([['#000000', 2], ['#ffffff', 0]] as [$color, $offset]) {
            $canvas->text($reference, $textX + $offset, $textY + $offset, function ($font) use ($color, $corner) {
                $font->file($this->fontBoldPath);
                $font->size(28);
                $font->color($color);
                $font->align($corner, 'center');
            });
        }
    }

    /**
     * The badge sits on the seam between the two photos: it belongs to the
     * pair, not to either pet.
     */
    private function addVersusBadge(ImageInterface $canvas): void
    {
        $center = (int) (self::CANVAS_SIZE / 2);

        $canvas->drawCircle(function ($draw) use ($center) {
            $draw->at($center, $center);
            $draw->radius(96);
            $draw->background(self::BACKGROUND);
            $draw->border('#ffffff', 8);
        });

        $canvas->text('VS', $center, $center, function ($font) {
            $font->file($this->fontBoldPath);
            $font->size(64);
            $font->color('#ffffff');
            $font->align('center', 'center');
        });
    }

    /**
     * A local file the image library can decode. Media Library photos win, and
     * only the public ones: a restricted photo must not leak into a preview
     * that any chat app can fetch.
     */
    private function photoPath(LostPet|FoundPet|SeenPet|null $post): ?string
    {
        if ($post === null) {
            return null;
        }

        $pet = $post->petable;

        if ($pet !== null && $pet->hasInvalidPhoto()) {
            return null;
        }

        $media = $pet?->primaryPublicPhoto();

        if ($media !== null) {
            foreach (['optimized', ''] as $conversion) {
                $path = $conversion === '' ? $media->getPath() : $media->getPath($conversion);

                if (file_exists($path)) {
                    return $path;
                }
            }
        }

        $legacy = $post->getPictureFile();

        return $legacy !== null && file_exists($legacy) ? $legacy : null;
    }
}
