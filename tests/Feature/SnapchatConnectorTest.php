<?php

namespace Tests\Feature;

use App\Connectors\SnapchatConnector;
use App\Models\Connector;
use App\Models\Event;
use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class SnapchatConnectorTest extends TestCase
{
    use RefreshDatabase;

    private function createSite(): Site
    {
        return Site::create([
            'name' => 'Test Site',
            'domain' => 'test.example.com',
            'token' => 'test-token-snap',
        ]);
    }

    private function createConnector(Site $site): Connector
    {
        return Connector::create([
            'site_id' => $site->id,
            'name' => 'Snapchat',
            'slug' => 'snapchat',
            'driver' => SnapchatConnector::class,
            'is_active' => true,
            'connector_settings' => [
                'pixel_id' => 'SNAP_PIXEL_789',
                'access_token' => 'snap-token-xyz',
            ],
        ]);
    }

    private function createEvent(Site $site, array $overrides = []): Event
    {
        return Event::create(array_merge([
            'uuid' => Str::uuid()->toString(),
            'site_id' => $site->id,
            'event_name' => 'purchase',
            'client_id' => 'grg.123.456',
            'source' => 'pixel',
            'payload' => [
                'properties' => [
                    'value' => 75.50,
                    'currency' => 'EUR',
                    'page_url' => 'https://example.com/order-complete',
                    'transaction_id' => 'ORDER-SNAP-001',
                ],
                'user_data' => [
                    'email' => hash('sha256', 'test@example.com'),
                    'sc_click_id' => 'snap_click_abc',
                ],
            ],
            'received_at' => now(),
        ], $overrides));
    }

    public function test_sends_event_to_snapchat_capi(): void
    {
        Http::fake([
            'tr.snapchat.com/*' => Http::response([
                'status' => 'VALID',
                'reason' => 'Events have been processed successfully.',
            ], 200),
        ]);

        $site = $this->createSite();
        $event = $this->createEvent($site);
        $connector = $this->createConnector($site);

        $driver = new SnapchatConnector($connector);
        $result = $driver->send($event);

        $this->assertEquals('sent', $result->status);
        $this->assertEquals(200, $result->statusCode);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'tr.snapchat.com/v3/SNAP_PIXEL_789/events')
                && $request['access_token'] === 'snap-token-xyz'
                && $request['data'][0]['event_name'] === 'PURCHASE'
                && $request['data'][0]['action_source'] === 'WEB'
                && $request['data'][0]['custom_data']['value'] === 75.50
                && $request['data'][0]['custom_data']['currency'] === 'EUR'
                && $request['data'][0]['custom_data']['order_id'] === 'ORDER-SNAP-001'
                && $request['data'][0]['user_data']['sc_click_id'] === 'snap_click_abc';
        });
    }

    public function test_maps_event_names_to_snapchat_standard(): void
    {
        Http::fake([
            'tr.snapchat.com/*' => Http::response(['status' => 'VALID'], 200),
        ]);

        $site = $this->createSite();
        $event = $this->createEvent($site, ['event_name' => 'add_to_cart']);
        $connector = $this->createConnector($site);

        $driver = new SnapchatConnector($connector);
        $driver->send($event);

        Http::assertSent(function ($request) {
            return $request['data'][0]['event_name'] === 'ADD_CART';
        });
    }

    public function test_returns_failure_on_http_error(): void
    {
        Http::fake([
            'tr.snapchat.com/*' => Http::response(['error' => 'Unauthorized'], 401),
        ]);

        $site = $this->createSite();
        $event = $this->createEvent($site);
        $connector = $this->createConnector($site);

        $driver = new SnapchatConnector($connector);
        $result = $driver->send($event);

        $this->assertEquals('failed', $result->status);
        $this->assertEquals(401, $result->statusCode);
    }

    public function test_detects_invalid_response_status(): void
    {
        Http::fake([
            'tr.snapchat.com/*' => Http::response([
                'status' => 'INVALID',
                'reason' => 'Invalid pixel ID',
            ], 200),
        ]);

        $site = $this->createSite();
        $event = $this->createEvent($site);
        $connector = $this->createConnector($site);

        $driver = new SnapchatConnector($connector);
        $result = $driver->send($event);

        $this->assertEquals('failed', $result->status);
        $this->assertEquals(200, $result->statusCode);
    }
}
