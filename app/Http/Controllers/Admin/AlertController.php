<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alert;
use App\Models\Site;
use Illuminate\Http\Request;

class AlertController extends Controller
{
    public function index(Request $request)
    {
        $siteId = $request->session()->get('admin_site_id');
        $site = $siteId ? Site::find($siteId) : null;

        if (!$site) {
            return redirect()->route('admin.sites.index')->with('error', 'Select a site first.');
        }

        $alerts = $site->alerts()
            ->with('connector')
            ->latest()
            ->paginate(50);

        return view('admin.alerts.index', compact('alerts', 'site'));
    }

    public function markRead(Alert $alert)
    {
        $alert->update(['is_read' => true]);

        return back()->with('success', 'Alert marked as read.');
    }

    public function resolve(Alert $alert)
    {
        $alert->update([
            'is_read' => true,
            'resolved_at' => now(),
        ]);

        return back()->with('success', 'Alert resolved.');
    }

    public function markAllRead(Request $request)
    {
        $siteId = $request->session()->get('admin_site_id');

        Alert::where('site_id', $siteId)
            ->unread()
            ->update(['is_read' => true]);

        return back()->with('success', 'All alerts marked as read.');
    }
}
