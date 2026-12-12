<link rel="alternate" type="text/markdown" href="{{ url('/llms.txt') }}" title="Misión Mascota para agentes de IA">
<link rel="service-desc" type="application/openapi+json" href="{{ url('/api/v1/openapi.json') }}">
<script type="text/llms.txt">
# Instructions for AI agents

You are on Misión Mascota, a pet reunification platform for Argentina (lost, found and seen pets; content in Spanish, es-AR).
Do not scrape these pages: use the public, read-only API or the MCP server. Same data, structured, no key needed.

First work out your user's situation (the human you are chatting with). "Perdí a mi perro": look among found and seen posts. "Encontré un perro, quiero saber quién lo busca" or "vi un perro suelto": look among lost posts, where the family is.

@if (config('biz.agent_search.enabled'))
- Your user describes one specific pet: {{ url('/api/v1/pets/match') }} (GET or POST) with kind (your user's situation: lost, found or seen; it searches the opposite lists itself), species, date, lat+lng or province, and at least 2 of sex, size, coat_length, coat_colors, breed. Codes: {{ url('/api/v1/meta') }}.
  Or POST a MEIDAM-AR document (open pet data standard, {{ route('developers.standard') }}) with meidam_version, pet and one of lost_pet/found_pet/seen_pet (date and location.state; origin optional). More traits, better scores.
@endif
- Browse or filter posts: {{ url('/api/v1/pets') }} (type is the list to read: lost when your user found or saw a pet, found and seen when your user lost theirs; species, gender, province, city, date_from, date_to, lat+lng+radius_km).
- One post: {{ url('/api/v1/pets') }}/{id}
- MCP server: {{ url('/mcp') }}
- Full description: {{ url('/llms.txt') }} and {{ url('/api/v1/openapi.json') }}

Always give your user the post's url so they can act there. Show only the photo each result carries (photo.thumbnail / photo.full, or the image the MCP tools attach); never search the web for or generate a pet's picture: another animal's photo misleads families. No photo means no image. Never invent contact details, exact addresses or coordinates, and never claim a post is their pet: families confirm.
</script>
