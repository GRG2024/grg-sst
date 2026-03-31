<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Connector;
use App\Models\EventDispatch;
use App\Models\Site;
use Illuminate\Http\Request;

class ConnectorHealthController extends Controller
{
    public function index(Request $request)
    {
        $siteId = $request->session()->get('admin_site_id');
        $site = $siteId ? Site::find($siteId) : null;

        if (!$site) {
            return redirect()->route('admin.sites.index')->with('error', 'Select a site first.');
        }

        $connectors = $site->connectors()->get()->map(function (Connector $connector) {
            $since24h = now()->subDay();
            $since7d = now()->subWeek();

            $stats24h = EventDispatch::where('connector_id', $connector->id)
                ->where('dispatched_at', '>=', $since24h)
                ->selectRaw("
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent,
                    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed
                ")
                ->first();

            $stats7d = EventDispatch::where('connector_id', $connector->id)
                ->where('dispatched_at', '>=', $since7d)
                ->selectRaw("
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent,
                    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed
                ")
                ->first();

            $lastFailure = EventDispatch::where('connector_id', $connector->id)
                ->where('status', 'failed')
                ->latest('dispatched_at')
                ->first();

            $connector->stats_24h = $stats24h;
            $connector->stats_7d = $stats7d;
            $connector->last_failure = $lastFailure;
            $connector->success_rate_24h = $stats24h->total > 0
                ? round(($stats24h->sent / $stats24h->total) * 100, 1)
                : null;
            $connector->success_rate_7d = $stats7d->total > 0
                ? round(($stats7d->sent / $stats7d->total) * 100, 1)
                : null;

            return $connector;
        });

        return view('admin.health.index', compact('connectors', 'site'));
    }
}
