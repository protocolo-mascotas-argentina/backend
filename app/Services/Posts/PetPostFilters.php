<?php

namespace App\Services\Posts;

use App\Enums\ColorTolerance;
use App\Enums\PetPostKind;
use App\Utils\Enums\AgeRange;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Everything a caller can ask of {@see PetPostQuery}: which kind of case, which
 * animal, which area, which window of time.
 *
 * Kept as data rather than a chain of builder calls so a search can be logged,
 * compared, cached or replayed, and so the four screens that search cases stop
 * each inventing their own reading of the same query string.
 */
final class PetPostFilters
{
    /**
     * A reported coat length is a guess, so a search for "medium" also accepts
     * the lengths either side of it — and never rejects a pet whose coat length
     * nobody recorded.
     */
    public const COAT_LENGTH_TOLERANCE = 1;

    /**
     * The colour pickers hand back this green when the user has not chosen a
     * colour at all.
     */
    private const UNSET_COLOR = '#00ff00';

    /**
     * @param  array<int, string>  $statuses  Post statuses to include.
     * @param  array<int, string>  $coatColors  Hex colours keyed by slot (1, 2, 3).
     * @param  array<int, int|string>  $tagIds
     */
    public function __construct(
        public readonly PetPostKind $kind,
        public readonly array $statuses = [],
        public readonly ?string $petName = null,
        public readonly ?string $species = null,
        public readonly ?string $gender = null,
        public readonly ?AgeRange $ageRange = null,
        public readonly ?int $breedId = null,
        public readonly ?string $breedName = null,
        public readonly ?int $size = null,
        public readonly int $sizeTolerance = 0,
        public readonly ?int $tailLength = null,
        public readonly ?string $collar = null,
        public readonly ?int $coatLength = null,
        public readonly int $coatLengthTolerance = 0,
        public readonly array $coatColors = [],
        public readonly ColorTolerance $colorTolerance = ColorTolerance::Medium,
        public readonly array $tagIds = [],
        public readonly ?Carbon $occurredBefore = null,
        public readonly ?Carbon $occurredAfter = null,
        public readonly ?float $latitude = null,
        public readonly ?float $longitude = null,
        public readonly ?float $radiusKm = null,
        public readonly ?string $city = null,
        public readonly ?string $state = null,
        public readonly ?string $sortColumn = null,
        public readonly bool $sortDescending = true,
        public readonly ?int $limit = null,
    ) {}

    /**
     * Every live case of one kind, nearest first when a centre is given. The
     * shape the maps and widgets ask for.
     */
    public static function activeOfKind(PetPostKind $kind, ?float $latitude = null, ?float $longitude = null, ?float $radiusKm = null, ?int $limit = null): self
    {
        return new self(
            kind: $kind,
            statuses: [PostStatus::ACTIVE->value],
            latitude: $latitude,
            longitude: $longitude,
            radiusKm: $radiusKm,
            sortColumn: $kind->dateColumn(),
            limit: $limit,
        );
    }

    /**
     * The public search form, which accepts both the `gender` / `species` names
     * and the older `pet_gender` / `pet_species` ones, and which searches by
     * name across every case regardless of the condition asked for.
     */
    public static function fromSearchRequest(Request $request): self
    {
        $petName = self::text($request->input('pet_name'));

        $kind = $petName !== null
            ? PetPostKind::Lost
            : (PetPostKind::tryFrom((string) $request->input('condition')) ?? PetPostKind::Lost);

        $extended = filter_var($request->input('extended_mode', false), FILTER_VALIDATE_BOOLEAN);

        return new self(
            kind: $kind,
            statuses: $extended
                ? [PostStatus::ACTIVE->value, PostStatus::EXPIRED->value]
                : [PostStatus::ACTIVE->value],
            petName: $petName,
            species: self::species($request->input('species', $request->input('pet_species'))),
            gender: self::gender($request->input('gender', $request->input('pet_gender'))),
            ageRange: AgeRange::tryFrom((string) $request->input('age_range')),
            breedId: self::number($request->input('breed_id')),
            size: self::number($request->input('size')),
            sizeTolerance: 1,
            tailLength: self::number($request->input('tail_length')),
            collar: self::text($request->input('collar')),
            coatLength: self::number($request->input('coat_length')),
            coatLengthTolerance: self::COAT_LENGTH_TOLERANCE,
            coatColors: self::colors([
                1 => $request->input('coat_color_1'),
                2 => $request->input('coat_color_2'),
            ]),
            tagIds: (array) ($request->input('tags') ?? []),
            occurredBefore: $kind === PetPostKind::Lost ? self::dateParts($request) : null,
            latitude: self::decimal($request->input('latitude')),
            longitude: self::decimal($request->input('longitude')),
            radiusKm: self::decimal($request->input('radius')),
            city: self::text($request->input('city')),
            state: self::text($request->input('state')),
        );
    }

    /**
     * The browse screen: no geography, but expired and reunited cases can be
     * opted back in and the results are paged by when they were posted.
     */
    public static function fromBrowseRequest(Request $request): self
    {
        $statuses = [PostStatus::ACTIVE->value];

        if ($request->boolean('include_expired')) {
            $statuses[] = PostStatus::EXPIRED->value;
        }

        if ($request->boolean('include_reunited')) {
            $statuses[] = PostStatus::REUNITED->value;
        }

        $tolerance = ColorTolerance::fromRequest($request->get('color_tolerance'));

        return new self(
            kind: PetPostKind::tryFrom((string) $request->get('condition')) ?? PetPostKind::Lost,
            statuses: $statuses,
            species: self::species($request->get('species')),
            gender: self::gender($request->get('gender')),
            breedName: self::text($request->get('breed')),
            size: self::number($request->get('size')),
            sizeTolerance: $tolerance === ColorTolerance::Loose ? 1 : 0,
            tailLength: self::number($request->get('tail_length')),
            coatLength: self::number($request->get('coat_length')),
            coatColors: self::colors([
                1 => $request->get('coat_color_1'),
                2 => $request->get('coat_color_2'),
                3 => $request->get('coat_color_3'),
            ]),
            colorTolerance: $tolerance,
            state: self::text($request->get('state')),
            sortColumn: 'created_at',
            sortDescending: $request->get('sort') !== 'oldest',
        );
    }

    /**
     * The moderator's finder, which always works from a geocoded address and
     * looks forward from the given date for found and seen cases.
     */
    public static function fromFinderRequest(Request $request, PetPostKind $kind, float $radiusKm): self
    {
        $date = self::dateParts($request);

        return new self(
            kind: $kind,
            statuses: [PostStatus::ACTIVE->value],
            petName: self::text($request->get('name')),
            species: self::species($request->get('pet_species')),
            gender: self::gender($request->get('pet_gender')),
            size: self::number($request->get('size')),
            sizeTolerance: 1,
            coatLength: self::number($request->get('coat_length')),
            coatLengthTolerance: self::COAT_LENGTH_TOLERANCE,
            coatColors: self::colors([
                1 => $request->get('coat_color_1'),
                2 => $request->get('coat_color_2'),
            ]),
            occurredBefore: $kind === PetPostKind::Lost ? $date : null,
            occurredAfter: $kind === PetPostKind::Lost ? null : $date,
            radiusKm: $radiusKm,
            city: self::text($request->get('city')),
            state: self::text($request->get('state')),
        );
    }

    /**
     * The filters actually in force, as short `key=value` lines. The search
     * screen shows these when a moderator asks why a case did or did not come
     * back.
     *
     * @return array<int, string>
     */
    public function describe(): array
    {
        $described = ['condition='.$this->kind->value];

        $fields = [
            'species' => $this->species,
            'gender' => $this->gender,
            'pet_name' => $this->petName,
            'breed_id' => $this->breedId,
            'breed' => $this->breedName,
            'age_range' => $this->ageRange?->value,
            'size' => $this->size,
            'tail_length' => $this->tailLength,
            'collar' => $this->collar,
            'coat_length' => $this->coatLength,
        ];

        foreach ($fields as $name => $value) {
            if ($value !== null) {
                $described[] = "{$name}={$value}";
            }
        }

        foreach ($this->coatColors as $slot => $color) {
            $described[] = "coat_color_{$slot}={$color}";
        }

        if ($this->coatColors !== []) {
            $described[] = 'color_tolerance='.$this->colorTolerance->value;
        }

        if ($this->radiusKm !== null) {
            $described[] = "radius={$this->radiusKm}km";
        }

        if ($this->latitude !== null && $this->longitude !== null) {
            $described[] = "location=({$this->latitude},{$this->longitude})";
        }

        if (in_array(PostStatus::EXPIRED->value, $this->statuses, true)) {
            $described[] = 'extended_mode=true';
        }

        if ($this->occurredBefore !== null) {
            $described[] = 'date='.$this->occurredBefore->format('Y-m-d');
        }

        if ($this->occurredAfter !== null) {
            $described[] = 'date='.$this->occurredAfter->format('Y-m-d');
        }

        return $described;
    }

    /**
     * Whether a centre for the search is known or can still be geocoded from
     * the town and province the user typed.
     */
    public function wantsGeofence(): bool
    {
        if ($this->radiusKm === null) {
            return false;
        }

        return ($this->latitude !== null && $this->longitude !== null)
            || $this->city !== null
            || $this->state !== null;
    }

    /**
     * Whether the coordinates have to be looked up before the search can run.
     */
    public function needsGeocoding(): bool
    {
        return $this->latitude === null || $this->longitude === null || $this->city !== null;
    }

    public function withCoordinates(?float $latitude, ?float $longitude): self
    {
        return new self(
            kind: $this->kind,
            statuses: $this->statuses,
            petName: $this->petName,
            species: $this->species,
            gender: $this->gender,
            ageRange: $this->ageRange,
            breedId: $this->breedId,
            breedName: $this->breedName,
            size: $this->size,
            sizeTolerance: $this->sizeTolerance,
            tailLength: $this->tailLength,
            collar: $this->collar,
            coatLength: $this->coatLength,
            coatLengthTolerance: $this->coatLengthTolerance,
            coatColors: $this->coatColors,
            colorTolerance: $this->colorTolerance,
            tagIds: $this->tagIds,
            occurredBefore: $this->occurredBefore,
            occurredAfter: $this->occurredAfter,
            latitude: $latitude,
            longitude: $longitude,
            radiusKm: $this->radiusKm,
            city: $this->city,
            state: $this->state,
            sortColumn: $this->sortColumn,
            sortDescending: $this->sortDescending,
            limit: $this->limit,
        );
    }

    /**
     * Colours actually asked for, dropping the picker's "nothing chosen" green.
     *
     * @param  array<int, mixed>  $values
     * @return array<int, string>
     */
    private static function colors(array $values): array
    {
        $colors = [];

        foreach ($values as $slot => $value) {
            $color = self::text($value);

            if ($color !== null && strtolower($color) !== self::UNSET_COLOR) {
                $colors[$slot] = $color;
            }
        }

        return $colors;
    }

    /**
     * The form splits the date into three selects.
     */
    private static function dateParts(Request $request): ?Carbon
    {
        $year = self::number($request->input('year'));
        $month = self::number($request->input('month'));
        $day = self::number($request->input('day'));

        if ($year === null || $month === null || $day === null) {
            return null;
        }

        return Carbon::createFromFormat('Y-m-d', sprintf('%04d-%02d-%02d', $year, $month, $day))->endOfDay();
    }

    private static function species(mixed $value): ?string
    {
        $species = self::text($value);

        return in_array($species, [Species::DOG->value, Species::CAT->value], true) ? $species : null;
    }

    /**
     * "U" is the form's way of saying the gender is unknown, which is not a
     * filter.
     */
    private static function gender(mixed $value): ?string
    {
        $gender = self::text($value);

        return in_array($gender, ['M', 'F'], true) ? $gender : null;
    }

    private static function text(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    private static function number(mixed $value): ?int
    {
        $text = self::text($value);

        return $text !== null && is_numeric($text) ? (int) $text : null;
    }

    private static function decimal(mixed $value): ?float
    {
        $text = self::text($value);

        return $text !== null && is_numeric($text) ? (float) $text : null;
    }
}
