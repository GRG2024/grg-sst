<?php

namespace Tests\Feature;

use App\Connectors\MetaConnector;
use App\Models\Connector;
use App\Models\Event;
use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class MetaConnectorTest extends TestCase
{
    use RefreshDatabase;

    private function createSite(): Site
    {
        return Site::create([
            'name' => 'Test Site',
            'domain' => 'test.example.com',
            'token' => 'test-token-meta',
        ]);
    }

    private function createEvent(Site $site, array $overrides = []): Event
    {
        return Event::create(array_merge([
            'uuid' => Str::uuid()->toString(),
            'site_id' => $site->id,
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

    private function createConnector(Site $site): Connector
    {
        return Connector::create([
            'site_id' => $site->id,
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

        $site = $this->createSite();
        $event = $this->createEvent($site);
        $connector = $this->createConnector($site);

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

        $site = $this->createSite();
        $event = $this->createEvent($site, ['event_name' => 'add_to_cart']);
        $connector = $this->createConnector($site);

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

        $site = $this->createSite();
        $event = $this->createEvent($site);
        $connector = $this->createConnector($site);

        $driver = new MetaConnector($connector);
        $result = $driver->send($event);

        $this->assertEquals('failed', $result->status);
        $this->assertEquals(401, $result->statusCode);
    }

    public function test_derives_meta_fields_from_items_array(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['events_received' => 1], 200),
        ]);

        $site = $this->createSite();
        $connector = $this->createConnector($site);

        // Event with GA4-style items array but NO explicit Meta fields
        $event = Event::create([
            'uuid' => Str::uuid()->toString(),
            'site_id' => $site->id,
            'event_name' => 'purchase',
            'client_id' => 'grg.123.456',
            'source' => 'pixel',
            'payload' => [
                'properties' => [
                    'transaction_id' => '1001',
                    'value' => 79.90,
                    'currency' => 'EUR',
                    'items' => [
                        ['item_id' => 'PIR-001', 'item_name' => 'PIR Detector', 'price' => 29.95, 'quantity' => 2],
                        ['item_id' => 'LED-5M', 'item_name' => 'LED Strip 5m', 'price' => 20.00, 'quantity' => 1],
                    ],
                ],
                'user_data' => [],
            ],
            'ip_hash' => hash('sha256', '127.0.0.1'),
            'ua_hash' => hash('sha256', 'TestAgent'),
            'received_at' => now(),
        ]);

        $driver = new MetaConnector($connector);
        $result = $driver->send($event);

        $this->assertEquals('sent', $result->status);

        Http::assertSent(function ($request) {
            $customData = $request['data'][0]['custom_data'];

            // content_ids derived from items
            if (!isset($customData['content_ids'])) return false;
            if ($customData['content_ids'] !== ['PIR-001', 'LED-5M']) return false;

            // contents derived from items
            if (!isset($customData['contents'])) return false;
            if (count($customData['contents']) !== 2) return false;
            if ($customData['contents'][0]['id'] !== 'PIR-001') return false;
            if ($customData['contents'][0]['quantity'] !== 2) return false;
            if ($customData['contents'][0]['item_price'] !== 29.95) return false;

            // num_items derived from items quantities
            if ($customData['num_items'] !== 3) return false;

            // order_id from transaction_id
            if ($customData['order_id'] !== '1001') return false;

            // value and currency pass through
            if ($customData['value'] !== 79.90) return false;
            if ($customData['currency'] !== 'EUR') return false;

            return true;
        });
    }
}
