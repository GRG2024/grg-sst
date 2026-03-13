<?php

namespace Tests\Feature;

use App\Connectors\MetaConnector;
use App\Models\Connector;
use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class MetaConnectorTest extends TestCase
{
    use RefreshDatabase;

    private function createEvent(array $overrides = []): Event
    {
        return Event::create(array_merge([
            'uuid' => Str::uuid()->toString(),
            'event_name' => 'purchase',
            'client_id' => 'GA1.1.123456789',
            'source' => 'pixel',
            'payload' => [
                'properties' => ['value' => 49.99, 'currency' => 'EUR', 'page_url' => 'https://example.com/checkout'],
                'user_data' => [
                    'email' => hash('sha256', 'test@example.com'),
                    'fbp' => 'fb.1.1234567890.987654321',
                ],
            ],
            'ip_hash' => hash('sha256', '127.0.0.1'),
            'ua_hash' => hash('sha256', 'TestAgent'),
            'received_at' => now(),
        ], $overrides));
    }

    private function createConnector(): Connector
    {
        return Connector::create([
            'name' => 'Meta',
            'slug' => 'meta',
            'driver' => MetaConnector::class,
            'connector_settings' => [
                'pixel_id' => '123456789',
                'access_token' => 'test_access_token',
            ],
            'is_active' => true,
        ]);
    }

    public function test_sends_event_to_meta_conversions_api(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['events_received' => 1], 200),
        ]);

        $event = $this->createEvent();
        $connector = $this->createConnector();

        $driver = new MetaConnector($connector);
        $result = $driver->send($event);

        $this->assertEquals('sent', $result->status);
        $this->assertEquals(200, $result->statusCode);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'graph.facebook.com/v21.0/123456789/events')
                && $request->hasHeader('Authorization', 'Bearer test_access_token')
                && $request['data'][0]['event_name'] === 'Purchase'
                && $request['data'][0]['custom_data']['value'] === 49.99
                && $request['data'][0]['custom_data']['currency'] === 'EUR'
                && $request['data'][0]['event_source_url'] === 'https://example.com/checkout'
                && isset($request['data'][0]['user_data']['em'])
                && isset($request['data'][0]['user_data']['fbp']);
        });
    }

    public function test_maps_event_names_to_meta_standard(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['events_received' => 1], 200),
        ]);

        $event = $this->createEvent(['event_name' => 'add_to_cart']);
        $connector = $this->createConnector();

        $driver = new MetaConnector($connector);
        $driver->send($event);

        Http::assertSent(function ($request) {
            return $request['data'][0]['event_name'] === 'AddToCart';
        });
    }

    public function test_returns_failure_on_http_error(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['error' => ['message' => 'Invalid token']], 401),
        ]);

        $event = $this->createEvent();
        $connector = $this->createConnector();

        $driver = new MetaConnector($connector);
        $result = $driver->send($event);

        $this->assertEquals('failed', $result->status);
        $this->assertEquals(401, $result->statusCode);
    }
}
