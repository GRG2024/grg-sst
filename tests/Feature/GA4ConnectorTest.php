<?php

namespace Tests\Feature;

use App\Connectors\GA4Connector;
use App\Models\Connector;
use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class GA4ConnectorTest extends TestCase
{
    use RefreshDatabase;

    private function createEvent(): Event
    {
        return Event::create([
            'uuid' => Str::uuid()->toString(),
            'event_name' => 'purchase',
            'client_id' => 'GA1.1.123456789',
            'source' => 'pixel',
            'payload' => [
                'properties' => ['value' => 99.99, 'currency' => 'EUR'],
                'user_data' => [],
            ],
            'ip_hash' => hash('sha256', '127.0.0.1'),
            'ua_hash' => hash('sha256', 'TestAgent'),
            'received_at' => now(),
        ]);
    }

    private function createConnector(): Connector
    {
        return Connector::create([
            'name' => 'GA4',
            'slug' => 'ga4',
            'driver' => GA4Connector::class,
            'connector_settings' => [
                'measurement_id' => 'G-TESTID',
                'api_secret' => 'test_secret',
            ],
            'is_active' => true,
        ]);
    }

    public function test_sends_event_to_measurement_protocol(): void
    {
        Http::fake([
            'www.google-analytics.com/*' => Http::response('', 204),
        ]);

        $event = $this->createEvent();
        $connector = $this->createConnector();

        $driver = new GA4Connector($connector);
        $result = $driver->send($event);

        $this->assertEquals('sent', $result->status);
        $this->assertEquals(204, $result->statusCode);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'measurement_id=G-TESTID')
                && str_contains($request->url(), 'api_secret=test_secret')
                && $request['client_id'] === 'GA1.1.123456789'
                && $request['events'][0]['name'] === 'purchase';
        });
    }

    public function test_returns_failure_on_http_error(): void
    {
        Http::fake([
            'www.google-analytics.com/*' => Http::response('Server Error', 500),
        ]);

        $event = $this->createEvent();
        $connector = $this->createConnector();

        $driver = new GA4Connector($connector);
        $result = $driver->send($event);

        $this->assertEquals('failed', $result->status);
        $this->assertEquals(500, $result->statusCode);
    }
}
