<?php

namespace App\Http\Controllers;

use App\Models\Site;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Cookie;

class CookieSyncController extends Controller
{
    public function sync(Request $request): Response
    {
        $siteToken = $request->query('t');

        if (! $siteToken) {
            return $this->emptyResponse();
        }

        $site = Site::where('token', $siteToken)->where('is_active', true)->first();

        if (! $site) {
            return $this->emptyResponse();
        }

        $response = $this->emptyResponse();
        $minutes = 400 * 24 * 60; // 400 days in minutes

        // Determine cookie domain from tracking_domain or site domain
        $cookieDomain = $site->tracking_domain
            ? '.' . $site->tracking_domain
            : null;

        // Re-set client ID as HttpOnly server cookie (survives ITP)
        if ($cid = $request->cookie('_grg_cid')) {
            $response->headers->setCookie(new Cookie(
                '_grg_cid', $cid, now()->addMinutes($minutes),
                '/', $cookieDomain, true, true, false, 'Lax'
            ));
        }

        // Re-set attribution cookie (NOT HttpOnly — JS needs to read it)
        if ($attr = $request->cookie('_grg_attr')) {
            $response->headers->setCookie(new Cookie(
                '_grg_attr', $attr, now()->addMinutes($minutes),
                '/', $cookieDomain, true, false, false, 'Lax'
            ));
        }

        // Flag cookie so pixel knows sync is done
        $response->headers->setCookie(new Cookie(
            '__grg_ss', '1', now()->addMinutes($minutes),
            '/', $cookieDomain, true, false, false, 'Lax'
        ));

        // CORS headers for cross-subdomain requests
        $origin = $request->header('Origin');
        if ($origin) {
            $response->headers->set('Access-Control-Allow-Origin', $origin);
            $response->headers->set('Access-Control-Allow-Credentials', 'true');
        }

        return $response;
    }

    private function emptyResponse(): Response
    {
        return response('', 204);
    }
}
