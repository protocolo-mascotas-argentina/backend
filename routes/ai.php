<?php

use App\Mcp\Servers\PublicPetServer;
use Laravel\Mcp\Facades\Mcp;

/*
|--------------------------------------------------------------------------
| MCP Servers
|--------------------------------------------------------------------------
|
| Public, unauthenticated MCP server exposing read-only pet search over the
| same PublicPetQueryService as the /api/v1 endpoints. Only public posts are
| exposed, contact is masked, coordinates fuzzed. Described in llms.txt.
|
*/

Mcp::web('/mcp', PublicPetServer::class)
    ->middleware('throttle:30,1');
