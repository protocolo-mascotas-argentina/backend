<?php

namespace App\Services\PublicApi;

use App\Enums\PetPostKind;
use App\Http\Resources\PublicPetResource;
use App\Models\Breed;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Services\Comparison\CaseMatchSearch;
use App\Services\QuickSearch\PiiRedactor;
use App\Services\Standards\MeidamDocumentValidator;
use App\Utils\Enums\Gender;
use App\Utils\Enums\Source;
use App\Utils\Enums\Species;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Scored search for external AI agents acting for someone in a chat: the
 * agent describes one pet in plain codes, or as a MEIDAM-AR document, and our
 * engine ({@see CaseMatchSearch}) ranks our public cases of the opposite kind.
 *
 * Same privacy boundary as the rest of the public API: no contact at any
 * privacy level (the level only governs contact, which never leaves here),
 * fuzzed coordinates, animal photos only. Reposts from Instagram count too,
 * flagged in the reasons, which never mention accessories. Anonymous
 * and limited per IP across the API and MCP.
 */
class AgentPetMatch
{
    /**
     * Sizes, coat lengths and colours in the agent's words, mapped to the
     * values our posts store.
     */
    public const array SIZES = ['mini' => 1, 'small' => 2, 'medium' => 3, 'large' => 4, 'giant' => 5];

    public const array COAT_LENGTHS = ['hairless' => 0, 'short' => 1, 'medium' => 2, 'long' => 3];

    public const array COAT_COLORS = [
        'black' => '#000000',
        'white' => '#FFFFFF',
        'cream' => '#FFFDD0',
        'fawn' => '#E5AA70',
        'golden' => '#FFD700',
        'light_brown' => '#B5651D',
        'dark_brown' => '#654321',
        'reddish_brown' => '#A52A2A',
        'gray' => '#808080',
        'silver' => '#C0C0C0',
        'blue_gray' => '#8099B2',
    ];

    public const array SEXES = ['male' => Gender::MALE->value, 'female' => Gender::FEMALE->value, 'unknown' => Gender::UNDETERMINED->value];

    public const array TRAITS = ['sex', 'size', 'coat_length', 'coat_colors', 'breed'];

    public const int MIN_TRAITS = 2;

    /**
     * Stands in for the origin a MEIDAM-AR case requires: an agent's query is
     * nobody's published case. Only used to pass validation, never stored.
     */
    private const array QUERY_ORIGIN = ['publisher' => 'agente.invalid', 'id' => 'consulta', 'url' => 'https://agente.invalid/'];

    /**
     * Where each simple field comes from in a MEIDAM-AR document, so errors
     * point at the path the agent sent. {case} is lost_pet, found_pet or seen_pet.
     */
    private const array MEIDAM_PATHS = [
        'kind' => '{case}', 'date' => '{case}.{date}', 'lat' => '{case}.location.lat', 'lng' => '{case}.location.lng',
        'province' => '{case}.location.state', 'species' => 'pet.species', 'sex' => 'pet.gender', 'size' => 'pet.size',
        'coat_length' => 'pet.coat_length', 'coat_colors' => 'pet.coat_color_1', 'breed' => 'pet.breed', 'traits' => 'pet',
    ];

    /**
     * MEIDAM-AR pet fields the engine scores beyond the simple codes. Free
     * text never goes in: the engine doesn't read it.
     */
    private const array MEIDAM_EXTRA_TRAITS = [
        'date_of_birth', 'is_neutered', 'eyes_color', 'tail_length', 'collar', 'collar_color', 'idtag',
    ];

    private const array PUBLISH_ROUTES = [
        'lost' => ['dog' => 'lost-dogs.create', 'cat' => 'lost-cats.create'],
        'found' => ['dog' => 'found-dogs.create', 'cat' => 'found-cats.create'],
        'seen' => ['dog' => 'seen-dogs.create', 'cat' => 'seen-cats.create'],
    ];

    /**
     * What each kind means, said from the side of the agent's user: agents
     * (and people) keep sending the list they want to read instead of what
     * happened to them, which compares a found dog with other found dogs.
     * The opposite of {@see PublicPetQueryService::TYPES}.
     *
     * @var array<string, string>
     */
    public const array KINDS = [
        'lost' => 'Send this when your user (the human you are chatting with) lost their pet ("perdí a mi perro", "se me escapó"). The search looks among found and seen posts.',
        'found' => 'Send this when your user has a pet that is not theirs and wants to know who is looking for it ("encontré un perro", "quiero saber quién lo busca"). The search looks among lost posts.',
        'seen' => 'Send this when your user saw a loose pet and did not keep it ("vi un perro suelto"). The search looks among lost posts.',
    ];

    public function __construct(
        private CaseMatchSearch $matches,
        private AiUsageRecorder $recorder,
        private PiiRedactor $redactor,
        private MeidamDocumentValidator $documents,
    ) {}

    /**
     * The codes find_matching_pets accepts, for /api/v1/meta and list_vocabulary.
     *
     * @return array{kinds: array<string, string>, sizes: list<string>, coat_lengths: list<string>, coat_colors: list<string>, sexes: list<string>, min_traits: int}
     */
    public static function vocabulary(): array
    {
        return [
            'kinds' => self::KINDS,
            'sizes' => array_keys(self::SIZES),
            'coat_lengths' => array_keys(self::COAT_LENGTHS),
            'coat_colors' => array_keys(self::COAT_COLORS),
            'sexes' => array_keys(self::SEXES),
            'min_traits' => self::MIN_TRAITS,
        ];
    }

    public static function enabled(): bool
    {
        return (bool) config('biz.agent_search.enabled');
    }

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'kind' => ['required', Rule::in(PetPostKind::values())],
            'species' => ['required', Rule::in(['dog', 'cat'])],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after_or_equal:'.now()->subYear()->toDateString()],
            'lat' => ['nullable', 'required_with:lng', 'numeric', 'between:-56,-21'],
            'lng' => ['nullable', 'required_with:lat', 'numeric', 'between:-74,-53'],
            'province' => ['nullable', 'required_without:lat', Rule::in(array_values(config('biz.geo.states', [])))],
            'city' => ['nullable', 'string', 'max:80'],
            'sex' => ['nullable', Rule::in(array_keys(self::SEXES))],
            'size' => ['nullable', Rule::in(array_keys(self::SIZES))],
            'coat_length' => ['nullable', Rule::in(array_keys(self::COAT_LENGTHS))],
            'coat_colors' => ['nullable', 'array', 'max:3'],
            'coat_colors.*' => ['string', Rule::in(array_keys(self::COAT_COLORS))],
            'breed' => ['nullable', 'string', 'max:80'],
        ];
    }

    /**
     * Thin descriptions score every candidate alike and turn search into
     * trawling, so at least two traits must be usable.
     *
     * @param  array<string, mixed>  $input
     */
    public function missingTraits(array $input): ?string
    {
        if ($this->usableTraits($input) >= self::MIN_TRAITS) {
            return null;
        }

        return 'Describe at least '.self::MIN_TRAITS.' of: '.implode(', ', self::TRAITS).' (an unknown sex or an unrecognized breed does not count). Ask your user for what they remember.';
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function validate(array $input): array
    {
        $validator = Validator::make($input, self::rules());
        $validator->after(function ($validator) use ($input): void {
            if (! $validator->errors()->isEmpty()) {
                return;
            }

            if (($message = $this->missingTraits($input)) !== null) {
                $validator->errors()->add('traits', $message);
            }
        });

        return $validator->validate();
    }

    /**
     * Whether the agent sent a MEIDAM-AR document instead of the simple codes.
     *
     * @param  array<string, mixed>  $input
     */
    public static function isMeidam(array $input): bool
    {
        return isset($input['meidam_version']);
    }

    /**
     * A MEIDAM-AR document carrying the described pet and one case, checked
     * against the version it declares and turned into the simple query, plus
     * the extra traits the standard lets it carry. The case's origin and
     * status may be left out.
     *
     * @param  array<string, mixed>  $document
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function validateMeidam(array $document): array
    {
        $case = Arr::first(['lost_pet', 'found_pet', 'seen_pet'], fn (string $key): bool => isset($document[$key]));
        $checked = $document;

        if ($case !== null && is_array($document[$case])) {
            $checked[$case] = ['status' => 'A', 'origin' => self::QUERY_ORIGIN, ...$document[$case]];
        }

        $errors = $this->documents->validate($checked, (string) $document['meidam_version']);

        if ($errors === [] && $case === null) {
            $errors['lost_pet,found_pet,seen_pet'] = ['Send exactly one case: lost_pet, found_pet or seen_pet.'];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $kind = PetPostKind::from(Str::before($case, '_pet'));
        $pet = $document['pet'];
        $location = $document[$case]['location'];
        $colors = array_values(array_filter(array_map(
            fn (?string $hex): string|false => $hex === null ? false : array_search(strtoupper($hex), self::COAT_COLORS, true),
            [$pet['coat_color_1'] ?? null, $pet['coat_color_2'] ?? null, $pet['coat_color_3'] ?? null],
        )));

        $query = array_filter([
            'kind' => $kind->value,
            'species' => $pet['species'] === Species::CAT->value ? 'cat' : 'dog',
            'date' => $document[$case][$kind->dateColumn()],
            'lat' => $location['lat'] ?? null,
            'lng' => $location['lng'] ?? null,
            'province' => $location['state'],
            'sex' => array_search($pet['gender'] ?? null, self::SEXES, true) ?: null,
            'size' => array_search($pet['size'] ?? null, self::SIZES, true) ?: null,
            'coat_length' => isset($pet['coat_length']) ? (array_search($pet['coat_length'], self::COAT_LENGTHS, true) ?: null) : null,
            'coat_colors' => $colors,
            'breed' => $pet['breed'] ?? null,
        ], fn (mixed $value): bool => $value !== null && $value !== []);

        try {
            $validated = $this->validate($query);
        } catch (ValidationException $e) {
            throw ValidationException::withMessages(collect($e->errors())->mapWithKeys(fn (array $messages, string $field): array => [
                str_replace(['{case}', '{date}'], [$case, $kind->dateColumn()], self::MEIDAM_PATHS[Str::before($field, '.')] ?? $field) => $messages,
            ])->all());
        }

        return [...$validated, 'format' => 'meidam', 'extra_traits' => Arr::only($pet, self::MEIDAM_EXTRA_TRAITS)];
    }

    /**
     * Seconds until this IP may search again, or null when it may now.
     */
    public function retryAfter(?string $ip): ?int
    {
        foreach ($this->limits($ip) as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                return RateLimiter::availableIn($key);
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $query  validated input
     * @return array{searched: array{kind: string, among: list<string>}, results: list<array{score: int, reasons: list<string>, pet: array<string, mixed>}>, next_step?: array{message: string, publish_url: string}}
     */
    public function search(array $query, string $channel, ?string $ip, ?string $userAgent): array
    {
        foreach ($this->limits($ip) as $key => $max) {
            RateLimiter::hit($key, str_ends_with($key, ':day') ? 86400 : 60);
        }

        $kind = PetPostKind::from($query['kind']);
        $pet = $this->pet($query);
        $location = array_filter([
            'lat' => isset($query['lat']) ? (float) $query['lat'] : null,
            'lng' => isset($query['lng']) ? (float) $query['lng'] : null,
            'state' => $query['province'] ?? null,
        ], fn (mixed $value): bool => $value !== null);

        $results = $this->matches
            ->search($kind, $pet, Carbon::parse($query['date']), $location, fn (Builder $posts) => $this->publicScope($posts, $query['city'] ?? null))
            ->map(fn (array $match): array => [
                'score' => $match['score'],
                'reasons' => $this->reasons($pet, $match),
                'pet' => (new PublicPetResource($match['post']))->resolve(),
            ])
            ->values()
            ->all();

        $this->recorder->recordMatch($channel, $ip, $userAgent, $this->loggable($query), count($results), $results[0]['score'] ?? null);

        $searched = [
            'kind' => $kind->value,
            'among' => array_map(fn (PetPostKind $counterpart): string => $counterpart->value, $kind->counterparts()),
        ];

        if ($results !== []) {
            return ['searched' => $searched, 'results' => $results];
        }

        return [
            'searched' => $searched,
            'results' => [],
            'next_step' => [
                'message' => 'No public case matches yet. Suggest your user publish theirs on Misión Mascota (free): the matching engine then keeps comparing it every day against new cases and notifies them.',
                'publish_url' => route(self::PUBLISH_ROUTES[$query['kind']][$query['species']]),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function usableTraits(array $input): int
    {
        return collect([
            in_array($input['sex'] ?? null, ['male', 'female'], true),
            ! empty($input['size']),
            isset($input['coat_length']) && $input['coat_length'] !== '',
            ! empty($input['coat_colors']),
            $this->breed($input['species'] ?? null, $input['breed'] ?? null) !== null,
        ])->filter()->count();
    }

    /**
     * The described pet as an unsaved model, so the engine scores it like one
     * of ours.
     *
     * @param  array<string, mixed>  $query
     */
    private function pet(array $query): Pet
    {
        $colors = array_values(Arr::only(self::COAT_COLORS, $query['coat_colors'] ?? []));
        $breed = $this->breed($query['species'], $query['breed'] ?? null);

        return (new Pet)->forceFill([
            ...($query['extra_traits'] ?? []),
            'species' => $query['species'] === 'cat' ? Species::CAT->value : Species::DOG->value,
            'gender' => self::SEXES[$query['sex'] ?? 'unknown'],
            'size' => isset($query['size']) ? self::SIZES[$query['size']] : null,
            'coat_length' => isset($query['coat_length']) ? self::COAT_LENGTHS[$query['coat_length']] : null,
            'coat_color_1' => $colors[0] ?? null,
            'coat_color_2' => $colors[1] ?? null,
            'coat_color_3' => $colors[2] ?? null,
            'breed_id' => $breed?->id,
            'breed' => $breed?->name,
        ]);
    }

    private function breed(?string $species, ?string $name): ?Breed
    {
        $name = trim((string) $name);

        if ($name === '' || ! in_array($species, ['dog', 'cat'], true)) {
            return null;
        }

        return Breed::query()
            ->where('species', $species === 'cat' ? Species::CAT->value : Species::DOG->value)
            ->where('enabled', true)
            ->where(fn (Builder $query) => $query->where('name', $name)->orWhere('alt_name', $name))
            ->first()
            ?->resolved();
    }

    /**
     * Every active case, reposts included, optionally within a city. The
     * privacy level only decides who sees contact details, and none leave
     * through here.
     *
     * @param  Builder<LostPet|FoundPet|SeenPet>  $posts
     */
    private function publicScope(Builder $posts, ?string $city): void
    {
        if ($city !== null && trim($city) !== '') {
            $posts->whereHas('location', fn (Builder $location) => $location->where('city', 'like', '%'.trim($city).'%'));
        }
    }

    /**
     * Why a candidate came up, in plain words the agent can repeat. Built from
     * the traits the agent sent, so accessory details never show up here.
     *
     * @param  array{post: LostPet|FoundPet|SeenPet, distance_km: float|null, days_apart: int}  $match
     * @return list<string>
     */
    private function reasons(Pet $query, array $match): array
    {
        $ours = $match['post']->petable;
        $reasons = [];

        if ($query->breed_id !== null && $query->breed_id === $ours->breed_id) {
            $reasons[] = 'same breed';
        }

        if ($query->size !== null && $ours->size !== null) {
            $gap = abs((int) $query->size - (int) $ours->size);
            $reasons = [...$reasons, ...match ($gap) {
                0 => ['same size'],
                1 => ['similar size'],
                default => [],
            }];
        }

        if ($query->coat_length !== null && $ours->coat_length !== null && (int) $query->coat_length === (int) $ours->coat_length) {
            $reasons[] = 'same coat length';
        }

        $ourColors = array_map('strtoupper', array_filter([$ours->coat_color_1, $ours->coat_color_2, $ours->coat_color_3]));
        $shared = array_intersect(array_filter([$query->coat_color_1, $query->coat_color_2, $query->coat_color_3]), $ourColors);

        if ($shared !== []) {
            $reasons[] = 'shares coat color: '.implode(', ', array_keys(array_intersect(self::COAT_COLORS, $shared)));
        }

        if ($query->gender !== Gender::UNDETERMINED->value && $query->gender === $ours->gender) {
            $reasons[] = 'same sex';
        }

        $reasons[] = $match['distance_km'] !== null ? $match['distance_km'].' km away' : 'same province';
        $reasons[] = $match['days_apart'] === 0 ? 'same day' : $match['days_apart'].' days apart';

        if ($match['post']->source === Source::Instagram) {
            $reasons[] = 'repost from Instagram';
        }

        return $reasons;
    }

    /**
     * What is kept of a query: the codes as sent, the city without digits and
     * coordinates rounded to about a kilometre.
     *
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private function loggable(array $query): array
    {
        return array_filter([
            ...Arr::only($query, ['format', 'kind', 'species', 'date', 'province', 'sex', 'size', 'coat_length', 'coat_colors']),
            'breed' => isset($query['breed']) ? mb_substr($this->redactor->place($query['breed']) ?? '', 0, 80) : null,
            'city' => $this->redactor->place($query['city'] ?? null),
            'lat' => isset($query['lat']) ? round((float) $query['lat'], 2) : null,
            'lng' => isset($query['lng']) ? round((float) $query['lng'], 2) : null,
        ], fn (mixed $value): bool => $value !== null && $value !== '' && $value !== []);
    }

    /**
     * @return array<string, int>
     */
    private function limits(?string $ip): array
    {
        $ip ??= 'unknown';

        return [
            "agent-search:{$ip}:minute" => (int) config('biz.agent_search.per_minute'),
            "agent-search:{$ip}:day" => (int) config('biz.agent_search.per_day'),
        ];
    }
}
