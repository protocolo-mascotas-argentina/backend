<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\AttachesPetPhotos;
use App\Models\AiUsageEvent;
use App\Services\PublicApi\AgentPetMatch;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description(<<<'TXT'
Find public posts on Misión Mascota (Argentina) that may be the pet your user (the human you are chatting with) describes, ranked by the site's matching engine. A lost pet is compared with found and seen posts; a found or seen pet with lost posts. Prefer this over search_pets whenever your user describes one specific animal.

kind is your user's own situation, not the list to search; the engine picks the opposite lists:
- lost: your user lost their pet ("perdí a mi perro", "se me escapó"). Searches found and seen posts.
- found: your user has a pet that is not theirs and want to know who is looking for it ("encontré un perro", "quiero saber quién lo busca", "apareció un gato en casa"). Searches lost posts.
- seen: your user saw a loose pet and did not keep it ("vi un perro suelto"). Searches lost posts.
Never send lost for someone who found a pet: that compares it with other found pets and misses its family. If it is unclear whether the pet is theirs, ask.

Send the species, kind, the date and the place, plus at least 2 of: sex, size, coat_length, coat_colors, breed. If you already have the case as a MEIDAM-AR document, send it as meidam_document instead. Translate what your user says into the listed codes; geocode the place yourself and send lat/lng, or send the province. If you get an error about missing traits, ask your user and try again.

The response says which lists were searched (searched.among); tell your user ("busqué entre los perdidos"). Each result has a 0-100 score, plain reasons and the public post with its url. The photos of the top results come attached as images: show those exact images (or link photo.full), never an image found by searching the web or generated, since another animal's photo misleads the family. Show the url so your user can check; never claim it is their pet. Contact details are never available here: your user contacts the family from the post page. When nothing matches, the response suggests publishing the case.
TXT)]
class FindMatchingPetsTool extends Tool
{
    use AttachesPetPhotos;

    protected string $name = 'find_matching_pets';

    public function shouldRegister(): bool
    {
        return AgentPetMatch::enabled();
    }

    public function handle(Request $request, AgentPetMatch $matcher): Response|ResponseFactory
    {
        $ip = request()->ip();

        if ($matcher->retryAfter($ip) !== null) {
            return Response::error('Too many searches from this address. Try again later.');
        }

        try {
            $document = $request->get('meidam_document');
            $query = is_array($document) ? $matcher->validateMeidam($document) : $matcher->validate($request->all());
        } catch (ValidationException $e) {
            return Response::error(implode(' ', $e->validator->errors()->all()));
        }

        $found = $matcher->search($query, AiUsageEvent::CHANNEL_MCP, $ip, request()->userAgent());

        return Response::make([
            Response::json($found),
            ...$this->petPhotos(array_column($found['results'], 'pet')),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'kind' => $schema->string()->enum(['lost', 'found', 'seen'])
                ->description('Required unless meidam_document is sent. Your user\'s own situation (the human you are chatting with), not the list to search: lost (your user lost their pet; searches found and seen posts), found (your user has someone else\'s pet and want to know who is looking for it; searches lost posts), seen (they saw a loose pet and did not keep it; searches lost posts).'),
            'species' => $schema->string()->enum(['dog', 'cat'])->description('Required unless meidam_document is sent.'),
            'date' => $schema->string()
                ->description('Required unless meidam_document is sent. When it was lost, found or seen (YYYY-MM-DD, within the last year).'),
            'lat' => $schema->number()->description('Latitude of the place, geocoded by you. Send with lng; then province is optional.'),
            'lng' => $schema->number()->description('Longitude of the place. Send with lat.'),
            'province' => $schema->string()->description('Argentine province, verbatim from list_vocabulary. Required without lat/lng.'),
            'city' => $schema->string()->description('Optional city or locality to narrow the results.'),
            'sex' => $schema->string()->enum(array_keys(AgentPetMatch::SEXES)),
            'size' => $schema->string()->enum(array_keys(AgentPetMatch::SIZES)),
            'coat_length' => $schema->string()->enum(array_keys(AgentPetMatch::COAT_LENGTHS)),
            'coat_colors' => $schema->array()
                ->items($schema->string()->enum(array_keys(AgentPetMatch::COAT_COLORS)))
                ->description('Up to 3 coat colours, main one first.'),
            'breed' => $schema->string()->description('Breed name in Spanish as used in Argentina (e.g. "Caniche", "Labrador"). Mixed breeds: leave it out.'),
            'meidam_document' => $schema->object()->description('Instead of the fields above: a MEIDAM-AR document (open pet data standard, '.route('developers.standard').') with meidam_version, pet and exactly one of lost_pet, found_pet or seen_pet. The case needs its date and location.state; origin and status may be left out. Its extra traits (eyes, tail, neutered, collar) improve the score.'),
        ];
    }
}
