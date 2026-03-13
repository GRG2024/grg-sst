<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;

class EventLogController extends Controller
{
    public function index()
    {
        $events = Event::with('dispatches.connector')
            ->latest('received_at')
            ->paginate(50);

        return view('admin.events.index', compact('events'));
    }
}
