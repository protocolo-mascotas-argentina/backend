# Mision Mascota

> Mision Mascota ({{ $baseUrl }}) is a pet reunification platform for Argentina. It helps owners find lost pets ("perdidos"), reunite found pets ("encontrados en tránsito") with their families, and record sightings of pets seen but not retained ("avistados sin retener"). Content is in Spanish (es-AR). A matching engine compares lost and found pets by physical traits, geographic proximity, and dates.

## For AI agents & assistants

A public, read-only JSON API exposes active and reunited posts. It requires no authentication and is rate-limited (30 requests/minute per IP). Contact details are never exposed and coordinates are approximated to ~1km. Use it instead of scraping HTML.

- [API vocabulary]({{ $baseUrl }}/api/v1/meta): Valid values for filters — post types, species, genders, statuses, and Argentine provinces.
- [Search pets]({{ $baseUrl }}/api/v1/pets): List posts. Query params: `type` (lost|found|seen), `species` (dog|cat), `gender` (M|F|U), `province`, `city`, `date_from`, `date_to`, `lat`+`lng`+`radius_km` (geo search), `page`, `per_page` (max 50). Returns paginated JSON.
- [Get a pet]({{ $baseUrl }}/api/v1/pets/{id}): Single public post by pet id.
- [Find matching pets]({{ $baseUrl }}/api/v1/pets/match): `GET` with query parameters (`coat_colors` comma-separated) or `POST` JSON, describing one pet (`kind` = your user's situation: `lost` if they lost it, `found` if they have someone else's pet, `seen` if they saw it loose; `species`, `date`, `lat`+`lng` or `province`, plus at least 2 of `sex`, `size`, `coat_length`, `coat_colors`, `breed`). Returns up to 20 public posts ranked by the site's matching engine, each with a 0–100 score and plain reasons. Limited per IP. Answers 404 while switched off.
- [OpenAPI 3.1]({{ $baseUrl }}/api/v1/openapi.json): Machine-readable description of every endpoint and code.

Example: `{{ $baseUrl }}/api/v1/pets?type=lost&species=dog&province=Buenos%20Aires`

If you already have the case as a [MEIDAM-AR]({{ $baseUrl }}/desarrolladores/estandar) document (open pet data standard, draft; [JSON Schema of the whole document]({{ $baseUrl }}/desarrolladores/estandar/0.3.0/pet.schema.json)), `POST` it to `/api/v1/pets/match` as is: `meidam_version`, `pet` and one of `lost_pet`/`found_pet`/`seen_pet` with its date and `location.state` (`origin` and `status` optional). Its extra traits (eyes, tail, neutered, collar) improve the score. MCP: pass it as `meidam_document`.

Match example: `{{ $baseUrl }}/api/v1/pets/match?kind=lost&species=dog&date=2026-11-20&province=Buenos%20Aires&sex=male&size=medium&coat_colors=black,white`

Human-readable guide for agent builders: [Misión Mascota para agentes de IA]({{ $baseUrl }}/desarrolladores/agentes).

### How to search pets

**First work out your user's situation** ("your user" is the human you are chatting with, not anyone in the posts). People and agents often mix it up, and searching the wrong list hides the match:

| Your user says | Their situation | Look among | `/api/v1/pets` | `/api/v1/pets/match` |
|---|---|---|---|---|
| "Perdí a mi perro", "se me escapó" | Their pet is lost | found and seen posts | `type=found` and `type=seen` | `kind=lost` |
| "Encontré un perro", "quiero saber quién lo busca" | They have someone else's pet | lost posts, where its family is | `type=lost` | `kind=found` |
| "Vi un perro suelto" (did not keep it) | They saw a loose pet | lost posts | `type=lost` | `kind=seen` |

`type` is the list you read; `kind` is what happened to your user, and match searches the opposite lists itself (the response says which, in `searched.among`). Never send `kind=lost` for someone who found a pet. If you cannot tell whether the pet is theirs, ask.

**When your user describes one specific pet** ("I lost my brown and white dog in Quilmes on Saturday"), use `/api/v1/pets/match` (MCP: `find_matching_pets`). Map what they say to the codes in the `match` block of `/api/v1/meta`, geocode the place yourself, and if the response asks for more traits, ask your user instead of guessing. Show each result's `url` and photo and let them judge; never claim a result is their pet. When nothing matches, the response carries a link to publish the case so the engine keeps searching every day.

For browsing or broad questions, filter:

1. **Read the vocabulary first.** Fetch `/api/v1/meta` (or call `list_vocabulary`) to get the exact accepted values — especially province names, which must match the Argentine list verbatim.
2. **Filter broad, then narrow.** Start with `type` + `species` + `province`; add `city`, `gender`, or a `date_from`/`date_to` window only if too many results come back. Every filter is optional and combined with AND.
3. **Search "near a place" by geo.** Geocode the place to `lat`+`lng` and pass `radius_km` (max 500) instead of `city`. Coordinates are fuzzed ~1km, which is fine for radius search.
4. **To reunite a pet, search the opposite type** (see the table above): same `species`, same `province`/geo radius and an overlapping date range — that is how matches are found.
5. **Paginate** with `page` and `per_page` (max 50); read `pagination` to know when to stop.
6. **Always surface the `url`.** Link the user to the canonical post so they can act. Never claim or invent contact details, exact addresses, or precise coordinates — they are withheld by design.

### MCP server

An MCP (Model Context Protocol) server is available at `{{ $baseUrl }}/mcp` (HTTP, no auth). Tools: `list_vocabulary`, `search_pets`, `get_pet`, and `find_matching_pets` while scored search is on. Same data and privacy guarantees as the JSON API.

## Key pages

- [Home]({{ $baseUrl }}/): Overview and entry points.
- [How it works]({{ $baseUrl }}/como-funciona): Explanation of the platform.
- [Search pets (web)]({{ $baseUrl }}/buscar): Human-facing search.
- [Lost pets listing]({{ $baseUrl }}/listado/perdidos): Recent lost pets.
- [Found pets listing]({{ $baseUrl }}/listado/encontrados): Recent found pets.
- [Sightings listing]({{ $baseUrl }}/listado/avistados): Recent sightings.
- [Map]({{ $baseUrl }}/mapa): Geographic view of posts.
- [Blog]({{ $baseUrl }}/blog): Articles and guidance.

## Reporting a pet

- [Report a lost dog]({{ $baseUrl }}/perdidos/caninos)
- [Report a lost cat]({{ $baseUrl }}/perdidos/felinos)
- [Report a found dog]({{ $baseUrl }}/encontrados/caninos)
- [Report a found cat]({{ $baseUrl }}/encontrados/felinos)
- [Report a sighting]({{ $baseUrl }}/avistados/animales)

## Usage terms

- Only publicly visible posts are exposed. Do not attempt to recover contact details, exact addresses, or precise coordinates — they are intentionally withheld.
- Photos: show only the image in a result's `photo` (or the image the MCP tools attach), or link it. Never search the web for, or generate, a picture of a pet from these results: another animal's photo can send a family the wrong way. When `photo` is null, show no image.
- When surfacing a pet to a user, link back to its canonical page (the `url` field in API responses) so they can act on it.
- Model-training crawlers are disallowed via robots.txt; live-retrieval agents are welcome.
