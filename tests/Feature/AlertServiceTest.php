<?php

namespace Tests\Feature;

use App\Connectors\GA4Connector;
use App\Models\Alert;
use App\Models\Connector;
use App\Models\Event;
use App\Models\EventDispatch;
use App\Models\Site;
use App\Services\AlertService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AlertServiceTest extends TestCase
{
    use RefreshDatabase;

    private function createSite(): Site
    {
        return Site::create([
            'name' => 'Test Site',
            'domain' => 'alert-test.example.com',
            'token' => 'test-token-alerts',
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
                'measurement_id' => 'G-TEST',
                'api_secret' => 'secret',
            ],
            'is_active' => true,
        ]);
    }

    private function createEvent(Site $site): Event
    {
        return Event::create([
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
    }

    private function createDispatch(Event $event, Connector $connector, string $status = 'sent'): EventDispatch
    {
        return EventDispatch::create([
            'event_id' => $event->id,
            'connector_id' => $connector->id,
            'status' => $status,
            'status_code' => $status === 'sent' ? 204 : 500,
            'dispatched_at' => now(),
            'attempts' => 1,
        ]);
    }

    public function test_creates_alert_after_three_consecutive_failures(): void
    {
        $site = $this->createSite();
        $connector = $this->createConnector($site);
        $service = new AlertService();

        // Create 3 consecutive failed dispatches
        for ($i = 0; $i < 3; $i++) {
            $event = $this->createEvent($site);
            $this->createDispatch($event, $connector, 'failed');
        }

        $service->checkConnectorHealth($connector);

        $this->assertDatabaseHas('alerts', [
            'connector_id' => $connector->id,
            'type' => 'connector_failing',
            'severity' => 'warning',
        ]);
    }

    public function test_creates_critical_alert_after_five_consecutive_failures(): void
    {
        $site = $this->createSite();
        $connector = $this->createConnector($site);
        $service = new AlertService();

        for ($i = 0; $i < 5; $i++) {
            $event = $this->createEvent($site);
            $this->createDispatch($event, $connector, 'failed');
        }

        $service->checkConnectorHealth($connector);

        $this->assertDatabaseHas('alerts', [
            'connector_id' => $connector->id,
            'type' => 'connector_failing',
            'severity' => 'critical',
        ]);
    }

    public function test_does_not_create_alert_with_mixed_results(): void
    {
        $site = $this->createSite();
        $connector = $this->createConnector($site);
        $service = new AlertService();

        // fail, fail, success — not 3 consecutive failures
        $e1 = $this->createEvent($site);
        $this->createDispatch($e1, $connector, 'sent');

        $e2 = $this->createEvent($site);
        $this->createDispatch($e2, $connector, 'failed');

        $e3 = $this->createEvent($site);
        $this->createDispatch($e3, $connector, 'failed');

        $service->checkConnectorHealth($connector);

        $this->assertDatabaseCount('alerts', 0);
    }

    public function test_does_not_create_duplicate_alerts(): void
    {
        $site = $this->createSite();
        $connector = $this->createConnector($site);
        $service = new AlertService();

        for ($i = 0; $i < 3; $i++) {
            $event = $this->createEvent($site);
            $this->createDispatch($event, $connector, 'failed');
        }

        $service->checkConnectorHealth($connector);
        $service->checkConnectorHealth($connector);

        $this->assertDatabaseCount('alerts', 1);
    }

    public function test_creates_failure_rate_alert(): void
    {
        $site = $this->createSite();
        $connector = $this->createConnector($site);
        $service = new AlertService();

        // 8 failures, 2 successes = 80% failure rate
        for ($i = 0; $i < 8; $i++) {
            $event = $this->createEvent($site);
            $this->createDispatch($event, $connector, 'failed');
        }
        for ($i = 0; $i < 2; $i++) {
            $event = $this->createEvent($site);
            $this->createDispatch($event, $connector, 'sent');
        }

        $service->checkFailureRate($connector);

        $this->assertDatabaseHas('alerts', [
            'connector_id' => $connector->id,
            'type' => 'high_failure_rate',
            'severity' => 'critical',
        ]);
    }

    public function test_no_failure_rate_alert_with_few_dispatches(): void
    {
        $site = $this->createSite();
        $connector = $this->createConnector($site);
        $service = new AlertService();

        // Only 5 dispatches, all failed — but threshold is 10
        for ($i = 0; $i < 5; $i++) {
            $event = $this->createEvent($site);
            $this->createDispatch($event, $connector, 'failed');
        }

        $service->checkFailureRate($connector);

        $this->assertDatabaseCount('alerts', 0);
    }
}
