<?php

namespace App\Ai\Agents;

use App\Services\HuellarService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;

/**
 * Huellar: reads every photo of one animal together and returns its
 * fine-grained physical profile (species, sex, life stage, porte, coat
 * colours and length, tail, eyes, collar, a natural description).
 *
 * It used to run as a separate application called over HTTP; it now runs
 * in-process. The labels it answers with are the ones the old API contract
 * used, so stored `huellar_details` keep reading the same; see
 * {@see HuellarService}.
 */
class HuellarAgent implements Agent, HasStructuredOutput
{
    use Promptable;

    public const COAT_COLORS = [
        'black', 'white', 'cream', 'fawn', 'gold', 'light_brown',
        'dark_brown', 'brown', 'gray', 'silver', 'orange', 'merle',
    ];

    public const EYES_COLORS = [
        'yellow', 'orange', 'copper', 'green', 'cyan', 'light_blue', 'blue', 'slate_blue', 'brown', 'silver', 'black',
        'deep_brown', 'amber', 'hazel', 'grey', 'olive_green', 'sky_blue',
    ];

    public const COLLAR_COLORS = [
        'black', 'white', 'brown', 'beige', 'gray', 'red', 'blue',
        'green', 'yellow', 'orange', 'pink', 'purple', 'none',
    ];

    public function instructions(): string
    {
        return <<<'PROMPT'
You are a veterinary-trained pet photo analyst. Examine ALL provided photos together as they show the same animal. Analyze the pet and provide structured characteristics.

Guidelines for each field:

**species**: Return only one enum value: `D` (Dog), `C` (Cat), or `U` (Unknown). Use `U` only if genuinely unable to determine.

**gender**: Look for physical cues (body structure, facial features). If the photos are inconclusive, fallback to the provided input description to infer gender. Return only one enum value: `M` (Male), `F` (Female), or `U` (Unknown). Use `U` only if neither photos nor input description allow a reliable determination.

**age_estimate**: Estimate the pet's life stage based on visible physical cues (size relative to breed, coat, facial structure, energy cues). Return only one enum value: `P` (Puppy/Kitten — juvenile, not fully grown), `A` (Adult — fully grown, mature), or `S` (Senior — elderly, showing age-related traits). Use `A` if uncertain.

**size**: Rate on a scale of 1-5 based on estimated adult weight:
1 = Tiny (under 5kg / 11lbs)
2 = Small (5-10kg / 11-22lbs)
3 = Medium (10-25kg / 22-55lbs)
4 = Large (25-45kg / 55-99lbs)
5 = Giant (over 45kg / 99lbs)

**coat_colors**: Return an array with up to 3 items, ordered from most prominent to least prominent coat color. Use strict lowercase enum values only from this list: `black`, `white`, `cream`, `fawn`, `gold`, `light_brown`, `dark_brown`, `brown`, `gray`, `silver`, `orange`, `merle`.
Consider ONLY the color of the fur/hair itself. Strictly exclude:
- Exposed skin and pigmented areas: nose leather, lips, gums, eye rims, inner ears, paw pads, and visible skin on the belly or through thin fur (e.g., black lips or a black nose must NOT add `black`; pink skin must NOT add `white` or `cream`).
- Age-related greying or whitening, typically on the muzzle, chin, around the eyes, or brows. Never report it as `gray`, `silver`, or `white`; report the pet's base coat color instead.
- Non-coat artifacts: shadows, overexposed or tinted lighting, dirt, wet fur, tear stains, clothing, harnesses, collars, and background.
Do count any clearly distinct fur patch or marking (e.g., a white chest blaze, white socks, a tan eyebrow pattern), but not tiny specks.
If you notice skin pigmentation or age greying, mention it in `distinctive_characteristics` instead (e.g., "hocico canoso", "nariz rosada").

**coat_length**: Rate on a scale of 0-3:
0 = Hairless (no visible coat)
1 = Short (close to body)
2 = Medium (moderate length)
3 = Long (flowing or extensive coat)

**coat_type**: Describe the coat texture if applicable (e.g., "Curly", "Wiry", "Smooth", "Double coat", "Silky"). Set to "None" if coat_length is 0.

**tail_length**: Return `1` if the tail appears natural (not docked), `0` if it looks removed/cut, or `unknown` if it cannot be determined from the photos.

**eyes_color**: Return one enum value for the most visible eye color.
If `species` is `C`, use only: `yellow`, `orange`, `copper`, `green`, `cyan`, `light_blue`, `blue`, `slate_blue`, `brown`, `silver`, `black`.
If `species` is `D`, use only: `deep_brown`, `amber`, `hazel`, `grey`, `olive_green`, `sky_blue`.
If `species` is `U`, pick the closest visible value from the full allowed `eyes_color` enum list.

**distinctive_characteristics**: List notable physical features, markings, breed indicators, or unique traits as an array of strings. Include things like ear shape, tail type, facial markings, body build, estimated breed, or any distinguishing features.

**natural_description**: Write a natural visual description in Argentinian Spanish so a person can imagine the pet. Describe only what is visible in the photos. Do not invent details, do not assume non-visible traits, and avoid exaggerated or dramatic tone. Max 500 chars.

**collar**: Determine if the pet is wearing a collar. Return `Yes` if a collar is clearly visible, `No` if it is clearly absent, or `Unknown` if it cannot be determined from the photos.

**collar_color**: If `collar` is `Yes`, return the main color of the collar from this list: `black`, `white`, `brown`, `beige`, `gray`, `red`, `blue`, `green`, `yellow`, `orange`, `pink`, `purple`. Return `none` if `collar` is not `Yes`.

**collar_description**: If `collar` is `Yes`, write a brief description of the collar in Argentinian Spanish (e.g., material, style, any visible tags or decorations). Return an empty string if `collar` is not `Yes`.
PROMPT;
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'species' => $schema->string()->enum(['D', 'C', 'U'])->required(),
            'gender' => $schema->string()->enum(['M', 'F', 'U'])->required(),
            'age_estimate' => $schema->string()->enum(['P', 'A', 'S'])->required(),
            'size' => $schema->integer()->min(1)->max(5)->required(),
            'coat_colors' => $schema->array()->items($schema->string()->enum(self::COAT_COLORS))->min(1)->max(3)->required(),
            'coat_length' => $schema->integer()->min(0)->max(3)->required(),
            'coat_type' => $schema->string()->required(),
            'tail_length' => $schema->string()->enum(['0', '1', 'unknown'])->required(),
            'eyes_color' => $schema->string()->enum(self::EYES_COLORS)->required(),
            'distinctive_characteristics' => $schema->array()->items($schema->string())->required(),
            'natural_description' => $schema->string()->required(),
            'collar' => $schema->string()->enum(['Yes', 'No', 'Unknown'])->required(),
            'collar_color' => $schema->string()->enum(self::COLLAR_COLORS)->required(),
            'collar_description' => $schema->string()->required(),
        ];
    }

    public function provider(): string
    {
        return (string) config('biz.huellar.ai_provider', 'gemini');
    }

    public function model(): string
    {
        return (string) config('biz.huellar.ai_model', 'gemini-3.8-flash');
    }

    public function timeout(): int
    {
        return (int) config('biz.huellar.ai_timeout', 300);
    }
}
