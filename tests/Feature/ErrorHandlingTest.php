<?php

namespace Tests\Feature;

use App\Connectors\GA4Connector;
use App\Models\Connector;
use App\Models\Event;
use App\Models\EventDispatch;
use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class ErrorHandlingTest extends TestCase
{
    use RefreshDatabase;

    private function createSite(): Site
    {
        return Site::create([
            'name' => 'Error Test Site',
            'domain' => 'error-test.example.com',
            'token' => 'test-token-error',
        ]);
    }

    public function test_failed_dispatch_stores_error_message(): void
    {
        Http::fake([
            'www.google-analytics.com/*' => Http::response('Server Error', 500),
        ]);

        $site = $this->createSite();

        $connector = Connector::create([
            'site_id' => $site->id,
            'name' => 'GA4',
            'slug' => 'ga4',
            'driver' => GA4Connector::class,
            'connector_settings' => [
                'measurement_id' => 'G-TEST',
                'api_secret' => 'secret',
            ],
            'is_active' => true,
        ]);

        $event = Event::create([
            'uuid' => Str::uuid()->toString(),
            'site_id' => $site->id,
            'event_name' => 'page_view',
            'client_id' => 'test.123',
            'source' => 'pixel',
            'payload' => ['properties' => [], 'user_data' => []],
            'ip_hash' => hash('sha256', '127.0.0.1'),
            'ua_hash' => hash('sha256', 'TestAgent'),
            'received_at' => now(),
        ]);

        // Process the event directly via job
        $job = new \App\Jobs\ProcessEventJob($event);
        $job->handle(new \App\Services\AlertService());

        $dispatch = EventDispatch::where('event_id', $event->id)->first();
        $this->assertEquals('failed', $dispatch->status);
        $this->assertEquals(500, $dispatch->status_code);
        $this->assertNotNull($dispatch->error_message);
    }

    public function test_failed_dispatch_with_json_error_extracts_message(): void
    {
        Http::fake([
            'www.google-analytics.com/*' => Http::response(
                ['error' => ['message' => 'Invalid API key']],
                401
            ),
        ]);

        $site = $this->createSite();

        $connector = Connector::create([
            'site_id' => $site->id,
            'name' => 'GA4',
            'slug' => 'ga4',
            'driver' => GA4Connector::class,
            'connector_settings' => [
                'measurement_id' => 'G-TEST',
                'api_secret' => 'bad_key',
            ],
            'is_active' => true,
        ]);

        $event = Event::create([
            'uuid' => Str::uuid()->toString(),
            'site_id' => $site->id,
            'event_name' => 'page_view',
            'client_id' => 'test.456',
            'source' => 'pixel',
            'payload' => ['properties' => [], 'user_data' => []],
            'ip_hash' => hash('sha256', '127.0.0.1'),
            'ua_hash' => hash('sha256', 'TestAgent'),
            'received_at' => now(),
        ]);

        $job = new \App\Jobs\ProcessEventJob($event);
        $job->handle(new \App\Services\AlertService());

        $dispatch = EventDispatch::where('event_id', $event->id)->first();
        $this->assertEquals('failed', $dispatch->status);
        $this->assertEquals('Invalid API key', $dispatch->error_message);
    }

    public function test_successful_dispatch_has_no_error_message(): void
    {
        Http::fake([
            'www.google-analytics.com/*' => Http::response('', 204),
        ]);

        $site = $this->createSite();

        $connector = Connector::create([
            'site_id' => $site->id,
            'name' => 'GA4',
            'slug' => 'ga4',
            'driver' => GA4Connector::class,
            'connector_settings' => [
                'measurement_id' => 'G-TEST',
                'api_secret' => 'secret',
            ],
            'is_active' => true,
        ]);

        $event = Event::create([
            'uuid' => Str::uuid()->toString(),
            'site_id' => $site->id,
            'event_name' => 'page_view',
            'client_id' => 'test.789',
            'source' => 'pixel',
            'payload' => ['properties' => [], 'user_data' => []],
            'ip_hash' => hash('sha256', '127.0.0.1'),
            'ua_hash' => hash('sha256', 'TestAgent'),
            'received_at' => now(),
        ]);

        $job = new \App\Jobs\ProcessEventJob($event);
        $job->handle(new \App\Services\AlertService());

        $dispatch = EventDispatch::where('event_id', $event->id)->first();
        $this->assertEquals('sent', $dispatch->status);
        $this->assertNull($dispatch->error_message);
    }
}
