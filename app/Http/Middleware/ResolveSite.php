<?php

namespace App\Http\Middleware;

use App\Models\Site;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveSite
{
    public function handle(Request $request, Closure $next): Response
    {
        // API requests: resolve site by token (header or query param)
        $token = $request->header('X-Site-Token') ?? $request->query('site_token');

        if (!$token) {
            return response()->json(['error' => 'Missing site token.'], 401);
        }

        $site = Site::where('token', $token)->where('is_active', true)->first();

        if (!$site) {
            return response()->json(['error' => 'Invalid or inactive site token.'], 401);
        }

        $request->attributes->set('site', $site);

        return $next($request);
    }
}
