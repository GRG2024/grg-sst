<?php

namespace App\Http\Middleware;

use App\Models\Site;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSiteAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $siteId = $request->session()->get('admin_site_id');

        if ($siteId && $user && !$user->isSuperAdmin()) {
            $site = Site::find($siteId);
            if ($site && !$user->canManageSite($site)) {
                $request->session()->forget('admin_site_id');
                return redirect()->route('admin.sites.index')->with('error', 'You do not have access to that site.');
            }
        }

        return $next($request);
    }
}
