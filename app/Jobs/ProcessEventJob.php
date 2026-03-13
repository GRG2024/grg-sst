<?php

namespace App\Jobs;

use App\Connectors\ConnectorBase;
use App\Models\Connector;
use App\Models\Event;
use App\Models\EventDispatch;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessEventJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 30;

    public function __construct(public Event $event)
    {
    }

    public function handle(): void
    {
        $connectors = Connector::where('is_active', true)->get();

        foreach ($connectors as $connector) {
            $dispatch = EventDispatch::create([
                'event_id' => $this->event->id,
                'connector_id' => $connector->id,
                'status' => 'pending',
            ]);

            /** @var ConnectorBase $driver */
            $driver = new ($connector->driver)($connector);
            $result = $driver->send($this->event);

            $dispatch->update([
                'status' => $result->status,
                'status_code' => $result->statusCode,
                'response_body' => $result->body,
                'attempts' => $dispatch->attempts + 1,
                'dispatched_at' => now(),
            ]);
        }

        $this->event->update(['processed_at' => now()]);
    }
}
