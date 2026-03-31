<?php

namespace App\Jobs;

use App\Connectors\ConnectorBase;
use App\Models\Connector;
use App\Models\Event;
use App\Models\EventDispatch;
use App\Services\AlertService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessEventJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 30;

    public function __construct(public Event $event)
    {
    }

    public function handle(AlertService $alertService): void
    {
        $connectors = Connector::where('is_active', true)
            ->where('site_id', $this->event->site_id)
            ->get();

        foreach ($connectors as $connector) {
            $dispatch = EventDispatch::create([
                'event_id' => $this->event->id,
                'connector_id' => $connector->id,
                'status' => 'pending',
            ]);

            try {
                /** @var ConnectorBase $driver */
                $driver = new ($connector->driver)($connector);
                $result = $driver->send($this->event);

                $dispatch->update([
                    'status' => $result->status,
                    'status_code' => $result->statusCode,
                    'response_body' => $result->body,
                    'error_message' => $result->status === 'failed' ? $this->extractErrorMessage($result->body) : null,
                    'attempts' => $dispatch->attempts + 1,
                    'dispatched_at' => now(),
                ]);

                if ($result->status === 'failed') {
                    Log::warning('Dispatch failed', [
                        'connector' => $connector->name,
                        'site' => $connector->site_id,
                        'event' => $this->event->uuid,
                        'status_code' => $result->statusCode,
                        'error' => $this->extractErrorMessage($result->body),
                    ]);

                    $alertService->checkConnectorHealth($connector);
                    $alertService->checkFailureRate($connector);
                }
            } catch (\Throwable $e) {
                $dispatch->update([
                    'status' => 'failed',
                    'error_message' => $e->getMessage(),
                    'attempts' => $dispatch->attempts + 1,
                    'dispatched_at' => now(),
                ]);

                Log::error('Dispatch exception', [
                    'connector' => $connector->name,
                    'site' => $connector->site_id,
                    'event' => $this->event->uuid,
                    'exception' => $e->getMessage(),
                ]);

                $alertService->checkConnectorHealth($connector);
            }
        }

        $this->event->update(['processed_at' => now()]);
    }

    private function extractErrorMessage(?string $body): ?string
    {
        if (!$body) {
            return null;
        }

        $decoded = json_decode($body, true);

        if (json_last_error() === JSON_ERROR_NONE) {
            // Meta error format
            if (isset($decoded['error']['message'])) {
                return $decoded['error']['message'];
            }
            // Generic error field
            if (isset($decoded['message'])) {
                return $decoded['message'];
            }
            if (isset($decoded['error']) && is_string($decoded['error'])) {
                return $decoded['error'];
            }
        }

        return mb_substr($body, 0, 500);
    }
}
