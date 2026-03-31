<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventDispatch;
use App\Models\Site;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    private function currentSite(Request $request): ?Site
    {
        $siteId = $request->session()->get('admin_site_id');

        return $siteId ? Site::find($siteId) : null;
    }

    public function index(Request $request)
    {
        $site = $this->currentSite($request);

        if (! $site) {
            return redirect()->route('admin.sites.index')->with('error', 'Select a site first.');
        }

        return view('admin.analytics.index', compact('site'));
    }

    public function data(Request $request): JsonResponse
    {
        $site = $this->currentSite($request);

        if (! $site) {
            return response()->json(['error' => 'No site selected'], 400);
        }

        $period = $request->query('period', '7d');
        $days = match ($period) {
            '30d' => 30,
            '90d' => 90,
            default => 7,
        };

        $since = now()->subDays($days)->startOfDay();
        $yesterday = now()->subDay()->startOfDay();
        $today = now()->startOfDay();

        return response()->json([
            'kpi' => $this->getKpi($site, $since, $today, $yesterday),
            'event_volume' => $this->getEventVolume($site, $since),
            'delivery' => $this->getDeliveryPerformance($site, $since),
            'sources' => $this->getTopSources($site, $since),
            'pages' => $this->getTopPages($site, $since),
            'event_types' => $this->getEventTypes($site, $since),
        ]);
    }

    private function getKpi(Site $site, $since, $today, $yesterday): array
    {
        $totalEvents = Event::where('site_id', $site->id)
            ->where('received_at', '>=', $since)
            ->count();

        $uniqueVisitors = Event::where('site_id', $site->id)
            ->where('received_at', '>=', $since)
            ->distinct('client_id')
            ->count('client_id');

        $eventsToday = Event::where('site_id', $site->id)
            ->where('received_at', '>=', $today)
            ->count();

        $eventsYesterday = Event::where('site_id', $site->id)
            ->where('received_at', '>=', $yesterday)
            ->where('received_at', '<', $today)
            ->count();

        $changePercent = $eventsYesterday > 0
            ? round((($eventsToday - $eventsYesterday) / $eventsYesterday) * 100, 1)
            : ($eventsToday > 0 ? 100 : 0);

        $deliveryStats = EventDispatch::whereHas('event', fn ($q) => $q->where('site_id', $site->id))
            ->where('dispatched_at', '>=', $since)
            ->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent
            ")
            ->first();

        $successRate = $deliveryStats->total > 0
            ? round(($deliveryStats->sent / $deliveryStats->total) * 100, 1)
            : 100;

        return [
            'total_events' => $totalEvents,
            'unique_visitors' => $uniqueVisitors,
            'events_today' => $eventsToday,
            'events_yesterday' => $eventsYesterday,
            'change_percent' => $changePercent,
            'success_rate' => $successRate,
        ];
    }

    private function getEventVolume(Site $site, $since): array
    {
        $rows = Event::where('site_id', $site->id)
            ->where('received_at', '>=', $since)
            ->selectRaw("DATE(received_at) as date, event_name, COUNT(*) as count")
            ->groupByRaw("DATE(received_at), event_name")
            ->orderBy('date')
            ->get();

        $dates = [];
        $series = [];

        foreach ($rows as $row) {
            $dates[$row->date] = true;
            $series[$row->event_name][$row->date] = $row->count;
        }

        $sortedDates = array_keys($dates);
        sort($sortedDates);

        $datasets = [];
        foreach ($series as $eventName => $dateCounts) {
            $data = [];
            foreach ($sortedDates as $date) {
                $data[] = $dateCounts[$date] ?? 0;
            }
            $datasets[] = [
                'label' => $eventName,
                'data' => $data,
            ];
        }

        return [
            'labels' => $sortedDates,
            'datasets' => $datasets,
        ];
    }

    private function getDeliveryPerformance(Site $site, $since): array
    {
        $rows = DB::table('event_dispatches')
            ->join('connectors', 'event_dispatches.connector_id', '=', 'connectors.id')
            ->join('events', 'event_dispatches.event_id', '=', 'events.id')
            ->where('events.site_id', $site->id)
            ->where('event_dispatches.dispatched_at', '>=', $since)
            ->selectRaw("
                DATE(event_dispatches.dispatched_at) as date,
                connectors.name as connector_name,
                SUM(CASE WHEN event_dispatches.status = 'sent' THEN 1 ELSE 0 END) as sent,
                SUM(CASE WHEN event_dispatches.status = 'failed' THEN 1 ELSE 0 END) as failed
            ")
            ->groupByRaw("DATE(event_dispatches.dispatched_at), connectors.name")
            ->orderBy('date')
            ->get();

        $dates = [];
        $connectors = [];

        foreach ($rows as $row) {
            $dates[$row->date] = true;
            $connectors[$row->connector_name][$row->date] = [
                'sent' => (int) $row->sent,
                'failed' => (int) $row->failed,
            ];
        }

        $sortedDates = array_keys($dates);
        sort($sortedDates);

        $datasets = [];
        foreach ($connectors as $name => $dateCounts) {
            $sent = [];
            $failed = [];
            foreach ($sortedDates as $date) {
                $sent[] = $dateCounts[$date]['sent'] ?? 0;
                $failed[] = $dateCounts[$date]['failed'] ?? 0;
            }
            $datasets[] = [
                'connector' => $name,
                'sent' => $sent,
                'failed' => $failed,
            ];
        }

        return [
            'labels' => $sortedDates,
            'datasets' => $datasets,
        ];
    }

    private function getTopSources(Site $site, $since): array
    {
        $rows = Event::where('site_id', $site->id)
            ->where('received_at', '>=', $since)
            ->whereNotNull(DB::raw("payload->'attribution'->'last_touch'->>'utm_source'"))
            ->selectRaw("
                payload->'attribution'->'last_touch'->>'utm_source' as source,
                COUNT(*) as count
            ")
            ->groupByRaw("payload->'attribution'->'last_touch'->>'utm_source'")
            ->orderByDesc('count')
            ->limit(10)
            ->get();

        return [
            'labels' => $rows->pluck('source')->toArray(),
            'data' => $rows->pluck('count')->toArray(),
        ];
    }

    private function getTopPages(Site $site, $since): array
    {
        $rows = Event::where('site_id', $site->id)
            ->where('received_at', '>=', $since)
            ->whereNotNull(DB::raw("payload->'properties'->>'page_url'"))
            ->selectRaw("
                payload->'properties'->>'page_url' as page_url,
                COUNT(*) as count
            ")
            ->groupByRaw("payload->'properties'->>'page_url'")
            ->orderByDesc('count')
            ->limit(15)
            ->get();

        return $rows->map(fn ($r) => [
            'url' => $r->page_url,
            'count' => $r->count,
        ])->toArray();
    }

    private function getEventTypes(Site $site, $since): array
    {
        $rows = Event::where('site_id', $site->id)
            ->where('received_at', '>=', $since)
            ->selectRaw("event_name, COUNT(*) as count")
            ->groupBy('event_name')
            ->orderByDesc('count')
            ->get();

        return [
            'labels' => $rows->pluck('event_name')->toArray(),
            'data' => $rows->pluck('count')->toArray(),
        ];
    }
}
