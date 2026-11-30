<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEventRequest;
use App\Jobs\ProcessEventJob;
use App\Models\Event;
use App\Services\EventNormalizer;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;

class EventController extends Controller
{
    public function store(StoreEventRequest $request, EventNormalizer $normalizer)
    {
        $site = $request->attributes->get('site');
        $data = $normalizer->normalize($request->validated(), $request);

        $externalId = $request->validated('event_id');

        if ($externalId !== null && ($known = $this->known($site->id, $data['event_name'], $externalId))) {
            return $this->duplicate($known);
        }

        try {
            $event = $this->create($site->id, $data, $externalId);
        } catch (UniqueConstraintViolationException) {
            return $this->duplicate($this->known($site->id, $data['event_name'], $externalId));
        }

        ProcessEventJob::dispatch($event);

        return response()->json([
            'status' => 'accepted',
            'uuid' => $event->uuid,
        ], 202);
    }

    private function known(int $siteId, string $name, string $externalId): ?Event
    {
        return Event::where('site_id', $siteId)
            ->where('event_name', $name)
            ->where('external_id', $externalId)
            ->first();
    }

    private function duplicate(Event $event)
    {
        return response()->json(['status' => 'duplicate', 'uuid' => $event->uuid]);
    }

    private function create(int $siteId, array $data, ?string $externalId): Event
    {
        return Event::create([
            'uuid' => Str::uuid()->toString(),
            'site_id' => $siteId,
            'event_name' => $data['event_name'],
            'external_id' => $externalId,
            'client_id' => $data['client_id'],
            'source' => $data['source'],
            'payload' => $data['payload'],
            'ip_hash' => $data['ip_hash'],
            'ua_hash' => $data['ua_hash'],
            'received_at' => now(),
        ]);
    }
}
