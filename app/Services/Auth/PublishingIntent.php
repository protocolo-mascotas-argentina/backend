<?php

namespace App\Services\Auth;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Publishing a case sits behind auth+verified, so a family that clicked
 * "Perdí mi mascota" lands on the login screen with no idea why. Reading the
 * destination they were bounced away from lets that screen say it back to them
 * in their own words instead of asking them to guess.
 */
class PublishingIntent
{
    /**
     * The gated forms, mapped to what the family was in the middle of doing.
     *
     * @var array<string, string>
     */
    private const FORMS = [
        'lost-dogs.create' => 'publicar a tu mascota perdida',
        'lost-cats.create' => 'publicar a tu mascota perdida',
        'found-dogs.create' => 'publicar la mascota que encontraste',
        'found-cats.create' => 'publicar la mascota que encontraste',
        'quick-post.lost.resume' => 'publicar a tu mascota perdida',
        'quick-post.found.resume' => 'publicar la mascota que encontraste',
        'seen-dogs.create' => 'dar aviso de la mascota que viste',
        'seen-cats.create' => 'dar aviso de la mascota que viste',
        'seen-pets.create' => 'dar aviso de la mascota que viste',
        'photo-lookup.create' => 'buscar a tu mascota por foto',
        'quick-sighting.claim' => 'buscar a la familia de la mascota que viste',
    ];

    public function describe(?string $intendedUrl): ?string
    {
        $routeName = $this->formFor($intendedUrl);

        return $routeName === null ? null : self::FORMS[$routeName];
    }

    private function formFor(?string $intendedUrl): ?string
    {
        if ($intendedUrl === null || $intendedUrl === '') {
            return null;
        }

        $path = parse_url($intendedUrl, PHP_URL_PATH);

        if (! is_string($path)) {
            return null;
        }

        $path = '/'.trim($path, '/');

        try {
            $routeName = Route::getRoutes()->match(Request::create($path))->getName();
        } catch (HttpException) {
            return null;
        }

        return $routeName !== null && array_key_exists($routeName, self::FORMS) ? $routeName : null;
    }
}
