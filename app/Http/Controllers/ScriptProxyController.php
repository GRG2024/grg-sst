<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class ScriptProxyController extends Controller
{
    private const UPSTREAMS = [
        'gtm.js' => 'https://www.googletagmanager.com/gtm.js',
        'gtag.js' => 'https://www.googletagmanager.com/gtag/js',
        'fbevents.js' => 'https://connect.facebook.net/en_US/fbevents.js',
        'ttq.js' => 'https://analytics.tiktok.com/i18n/pixel/events.js',
        'pintrk.js' => 'https://s.pinimg.com/ct/core.js',
        'snap.js' => 'https://sc-static.net/scevent.min.js',
        'uet.js' => 'https://bat.bing.com/bat.js',
    ];

    public function proxy(Request $request, string $script): Response
    {
        $upstream = self::UPSTREAMS[$script] ?? null;

        if (! $upstream) {
            abort(404);
        }

        $queryString = $request->getQueryString();
        $url = $upstream . ($queryString ? '?' . $queryString : '');

        $cacheKey = 'script_proxy:' . md5($url);
        $ttl = 3600; // 1 hour

        $cached = Cache::has($cacheKey);

        $content = Cache::remember($cacheKey, $ttl, function () use ($url) {
            $response = Http::timeout(10)
                ->withHeaders(['User-Agent' => 'GRG-SST-Proxy/1.0'])
                ->get($url);

            return $response->successful() ? $response->body() : null;
        });

        if (! $content) {
            Cache::forget($cacheKey);
            abort(502);
        }

        return response($content, 200, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Cache-Control' => 'public, max-age=3600, s-maxage=3600',
            'X-Proxy-Cache' => $cached ? 'HIT' : 'MISS',
            'Access-Control-Allow-Origin' => '*',
        ]);
    }

    /**
     * List supported proxy scripts (for documentation / admin UI).
     */
    public static function supportedScripts(): array
    {
        return array_keys(self::UPSTREAMS);
    }
}
