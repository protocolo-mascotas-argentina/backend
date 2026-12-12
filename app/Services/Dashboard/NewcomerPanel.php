<?php

namespace App\Services\Dashboard;

use App\Models\User;
use App\Utils\WhatsApp\WhatsappNumber;

/**
 * Data behind the newcomer dashboard panel: where each report goes and how to ask for help.
 *
 * A newcomer has no posts yet, so the panel is only about publishing the first one.
 */
class NewcomerPanel
{
    /**
     * @return array{
     *     reportRoutes: array{lost: array{dog: string, cat: string}, found: array{dog: string, cat: string}, seen: string},
     *     supportLinks: ?array<string, string>
     * }
     */
    public function for(User $user): array
    {
        return [
            'reportRoutes' => [
                'lost' => [
                    'dog' => route('lost-dogs.create'),
                    'cat' => route('lost-cats.create'),
                ],
                'found' => [
                    'dog' => route('found-dogs.create'),
                    'cat' => route('found-cats.create'),
                ],
                'seen' => route('seen-pets.create'),
            ],
            'supportLinks' => $this->supportLinks($user),
        ];
    }

    /**
     * One prefilled WhatsApp link per point of the flow, keyed the way the panel tracks the choice.
     *
     * Null when no support phone is configured, so the panel hides the help instead of guessing a number.
     *
     * @return ?array<string, string>
     */
    protected function supportLinks(User $user): ?array
    {
        $phone = WhatsappNumber::from((string) config('biz.whatsapp_support_phone'));

        if ($phone === '') {
            return null;
        }

        $intro = 'Hola, soy '.($user->name ?: 'una persona').' (usuario #'.$user->id.'). Me registré en Misión Mascota y necesito ayuda para publicar.';

        $contexts = [
            'default' => null,
            'lost' => 'perdí una mascota',
            'found' => 'encontré una mascota',
        ];

        return array_map(
            fn (?string $context): string => 'https://wa.me/'.$phone.'?text='.rawurlencode(
                $context === null ? $intro : $intro.' Quiero reportar que '.$context.'.'
            ),
            $contexts,
        );
    }
}
