<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Site;
use Illuminate\Http\Request;

class EventLogController extends Controller
{
    public function index(Request $request)
    {
        $siteId = $request->session()->get('admin_site_id');
        $site = $siteId ? Site::find($siteId) : null;

        if (!$site) {
            return redirect()->route('admin.sites.index')->with('error', 'Select a site first.');
        }

        $events = $site->events()
            ->with('dispatches.connector')
            ->latest('received_at')
            ->paginate(50);

        return view('admin.events.index', compact('events', 'site'));
    }
}
