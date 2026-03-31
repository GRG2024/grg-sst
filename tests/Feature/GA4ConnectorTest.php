<?php

namespace Tests\Feature;

use App\Connectors\GA4Connector;
use App\Models\Connector;
use App\Models\Event;
use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class GA4ConnectorTest extends TestCase
{
    use RefreshDatabase;

    private function createSite(): Site
    {
        return Site::create([
            'name' => 'Test Site',
            'domain' => 'test.example.com',
            'token' => 'test-token-ga4',
        ]);
    }

    private function createEvent(Site $site): Event
    {
        return Event::create([
            'uuid' => Str::uuid()->toString(),
            'site_id' => $site->id,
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

    private function createConnector(Site $site): Connector
    {
        return Connector::create([
            'site_id' => $site->id,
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

        $site = $this->createSite();
        $event = $this->createEvent($site);
        $connector = $this->createConnector($site);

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

        $site = $this->createSite();
        $event = $this->createEvent($site);
        $connector = $this->createConnector($site);

        $driver = new GA4Connector($connector);
        $result = $driver->send($event);

        $this->assertEquals('failed', $result->status);
        $this->assertEquals(500, $result->statusCode);
    }

    public function test_sends_ecommerce_purchase_with_items(): void
    {
        Http::fake([
            'www.google-analytics.com/*' => Http::response('', 204),
        ]);

        $site = $this->createSite();
        $connector = $this->createConnector($site);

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
                    'tax' => 13.88,
                    'shipping' => 5.95,
                    'items' => [
                        ['item_id' => 'PIR-001', 'item_name' => 'PIR Detector', 'price' => 29.95, 'quantity' => 2],
                        ['item_id' => 'LED-5M', 'item_name' => 'LED Strip 5m', 'price' => 20.00, 'quantity' => 1],
                    ],
                    // Meta-specific fields that should be stripped
                    'content_ids' => ['PIR-001', 'LED-5M'],
                    'content_type' => 'product',
                    'contents' => [['id' => 'PIR-001', 'quantity' => 2]],
                    'num_items' => 3,
                ],
                'user_data' => [],
            ],
            'ip_hash' => hash('sha256', '127.0.0.1'),
            'ua_hash' => hash('sha256', 'TestAgent'),
            'received_at' => now(),
        ]);

        $driver = new GA4Connector($connector);
        $result = $driver->send($event);

        $this->assertEquals('sent', $result->status);

        Http::assertSent(function ($request) {
            $params = $request['events'][0]['params'];

            // items array should be present
            if (!isset($params['items']) || count($params['items']) !== 2) return false;
            if ($params['items'][0]['item_id'] !== 'PIR-001') return false;

            // Meta-specific fields should be stripped
            if (isset($params['content_ids'])) return false;
            if (isset($params['content_type'])) return false;
            if (isset($params['contents'])) return false;
            if (isset($params['num_items'])) return false;
            if (isset($params['content_name'])) return false;

            // GA4 fields should remain
            if ($params['value'] !== 79.90) return false;
            if ($params['currency'] !== 'EUR') return false;
            if ($params['transaction_id'] !== '1001') return false;

            return true;
        });
    }
}
