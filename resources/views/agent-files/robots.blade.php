# Mision Mascota — {{ $baseUrl }}
# Pet reunification platform for Argentina.
# Public read API for agents & AI: {{ $baseUrl }}/api/v1/pets
# See also: /llms.txt, /api/v1/openapi.json, /desarrolladores/agentes
# MCP server for AI assistants: {{ $baseUrl }}/mcp

User-agent: *
Disallow: /admin/
Disallow: /dashboard/
Disallow: */edit
Disallow: /login
Disallow: /register
Disallow: /password/
Disallow: /api/

# Allow the public, read-only AI/agent API
Allow: /api/v1/

# Allow important pages
Allow: /
Allow: /mascota/
Allow: /comparaciones/
Allow: /usuarios/
Allow: /desarrolladores/agentes

# Crawl-delay for respectful crawling
Crawl-delay: 1

# --- AI crawlers: allow live-retrieval agents ---
User-agent: ClaudeBot
Disallow: /admin/
Disallow: /dashboard/
Disallow: /api/
Allow: /api/v1/
Allow: /

User-agent: Claude-Web
Disallow: /admin/
Disallow: /dashboard/
Disallow: /api/
Allow: /api/v1/
Allow: /

User-agent: PerplexityBot
Disallow: /admin/
Disallow: /dashboard/
Disallow: /api/
Allow: /api/v1/
Allow: /

# --- AI crawlers: block model-training crawlers ---
User-agent: GPTBot
Disallow: /

User-agent: Google-Extended
Disallow: /

User-agent: Applebot-Extended
Disallow: /

User-agent: CCBot
Disallow: /

Sitemap: {{ $baseUrl }}/sitemap.xml
