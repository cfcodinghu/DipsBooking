<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Engine\Locale;
use App\Engine\Request;
use App\Engine\Response;

/**
 * Machine-read endpoints answer in English (D8, docs/DECISIONS.md).
 *
 * The Agent API (v1 and v2), the MCP server and the OAuth protocol endpoints
 * are read by programs and AI clients: operation titles, descriptions, the
 * OpenAPI/MCP contract and problem details stay English regardless of the
 * installation's locale. Browser pages (OAuth consent, agent reviews, the
 * connections screen) are for people and keep the user's language.
 */
final class MachineLocaleMiddleware
{
    public static function applies(string $path): bool
    {
        return AgentCorsMiddleware::applies($path)
            || $path === '/mcp'
            || str_starts_with($path, '/mcp/')
            || $path === '/api/agent'
            || str_starts_with($path, '/api/agent/');
    }

    public function handle(Request $request, callable $next): Response
    {
        if (self::applies($request->path())) {
            Locale::useMachineLocale();
        }

        return $next($request);
    }
}
