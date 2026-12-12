<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\FindMatchingPetsTool;
use App\Mcp\Tools\GetPetTool;
use App\Mcp\Tools\ListVocabularyTool;
use App\Mcp\Tools\SearchPetsTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;
use Laravel\Mcp\Server\Prompt;
use Laravel\Mcp\Server\Tool;

#[Name('Misión Mascota')]
#[Version('1.2.0')]
#[Instructions(<<<'TXT'
Misión Mascota is a pet reunification platform for Argentina. It tracks lost ("perdidos"),
found ("encontrados"), and seen ("avistados") pets. Use these tools to help users find or
identify pets:

- Call list_vocabulary first to learn valid filter values (types, species, genders, provinces).
  Province names must match that list verbatim.
- Use search_pets to find matching public posts. Filter broad first (type + species + province),
  then narrow with city, gender, or a date_from/date_to window. Every filter is optional and
  combined with AND.
- To search "near a place", geocode it to lat+lng and pass radius_km (max 500) instead of city;
  fuzzed ~1km coordinates are fine for radius search.
- First work out your user's situation (the human you are chatting with, not anyone in the
  posts); people and agents often mix it up:
  - "Perdí a mi perro", "se me escapó": their pet is lost. Look among found and seen posts
    (search_pets type=found and type=seen; find_matching_pets kind=lost).
  - "Encontré un perro", "quiero saber quién lo busca": they have someone else's pet. Look among
    lost posts, where its family is (search_pets type=lost; find_matching_pets kind=found).
  - "Vi un perro suelto" and did not keep it: look among lost posts (search_pets type=lost;
    find_matching_pets kind=seen).
  search_pets type is the list you read; find_matching_pets kind is what happened to your user,
  and it searches the opposite lists itself. If you cannot tell whether the pet is theirs, ask.
- To reunite a pet, use the same species, the same province/geo radius and an overlapping
  date range.
- Paginate with page/per_page (max 50); read the "pagination" block to know when to stop.
- Use get_pet for the full details of a specific post (by the numeric id from search_pets).
- When find_matching_pets is listed and the user describes one specific pet, use it instead
  of search_pets: it ranks candidates with the site's matching engine and explains why. Map
  what the user says to its codes (see the "match" block of list_vocabulary) and ask for
  missing traits rather than guessing.

Only public posts are exposed. Contact details are never available and coordinates are
approximate (~1km) for privacy. Content is in Spanish (es-AR). When you surface a pet to a
user, share its "url" so they can view the full post and take action. Never claim or invent
contact details, exact addresses, or precise coordinates. Show only the photos these tools
return (attached images or photo URLs); never search the web for or generate a pet's picture:
another animal's photo can send a family the wrong way.
TXT)]
class PublicPetServer extends Server
{
    /**
     * @var array<int, class-string<Tool>>
     */
    protected array $tools = [
        ListVocabularyTool::class,
        SearchPetsTool::class,
        GetPetTool::class,
        FindMatchingPetsTool::class,
    ];

    /**
     * @var array<int, class-string<Server\Resource>>
     */
    protected array $resources = [];

    /**
     * @var array<int, class-string<Prompt>>
     */
    protected array $prompts = [];
}
