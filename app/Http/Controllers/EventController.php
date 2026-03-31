<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEventRequest;
use App\Jobs\ProcessEventJob;
use App\Models\Event;
use App\Services\EventNormalizer;
use Illuminate\Support\Str;

class EventController extends Controller
{
    public function store(StoreEventRequest $request, EventNormalizer $normalizer)
    {
        $site = $request->attributes->get('site');
        $data = $normalizer->normalize($request->validated(), $request);

        $event = Event::create([
            'uuid' => Str::uuid()->toString(),
            'site_id' => $site->id,
            'event_name' => $data['event_name'],
            'client_id' => $data['client_id'],
            'source' => $data['source'],
            'payload' => $data['payload'],
            'ip_hash' => $data['ip_hash'],
            'ua_hash' => $data['ua_hash'],
            'received_at' => now(),
        ]);

        ProcessEventJob::dispatch($event);

        return response()->json([
            'status' => 'accepted',
            'uuid' => $event->uuid,
        ], 202);
    }
}
