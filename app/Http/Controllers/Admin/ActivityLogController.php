<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Site;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $siteId = $request->session()->get('admin_site_id');
        $site = $siteId ? Site::find($siteId) : null;

        if (!$site) {
            return redirect()->route('admin.sites.index')->with('error', 'Select a site first.');
        }

        $logs = $site->activityLogs()
            ->latest()
            ->paginate(50);

        return view('admin.activity.index', compact('logs', 'site'));
    }
}
