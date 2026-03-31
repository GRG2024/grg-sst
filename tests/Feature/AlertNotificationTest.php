<?php

namespace Tests\Feature;

use App\Connectors\GA4Connector;
use App\Mail\AlertNotification;
use App\Models\Alert;
use App\Models\Connector;
use App\Models\Event;
use App\Models\EventDispatch;
use App\Models\Site;
use App\Models\User;
use App\Services\AlertService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class AlertNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function createSiteWithUser(): array
    {
        $site = Site::create([
            'name' => 'Email Test Site',
            'domain' => 'email-test.example.com',
            'token' => 'test-token-email',
        ]);

        $user = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
        ]);

        $site->users()->attach($user);

        return [$site, $user];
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

    private function createFailedDispatches(Site $site, Connector $connector, int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            $event = Event::create([
                'uuid' => Str::uuid()->toString(),
                'site_id' => $site->id,
                'event_name' => 'page_view',
                'client_id' => 'test.123',
                'source' => 'pixel',
                'payload' => ['properties' => [], 'user_data' => []],
                'received_at' => now(),
            ]);

            EventDispatch::create([
                'event_id' => $event->id,
                'connector_id' => $connector->id,
                'status' => 'failed',
                'status_code' => 500,
                'dispatched_at' => now(),
                'attempts' => 1,
            ]);
        }
    }

    public function test_alert_email_is_sent_when_mailer_is_not_log(): void
    {
        config(['mail.default' => 'smtp']);
        Mail::fake();

        [$site, $user] = $this->createSiteWithUser();
        $connector = $this->createConnector($site);
        $this->createFailedDispatches($site, $connector, 3);

        $service = new AlertService();
        $service->checkConnectorHealth($connector);

        Mail::assertSent(AlertNotification::class, function ($mail) use ($user) {
            return $mail->hasTo($user->email);
        });
    }

    public function test_alert_email_is_not_sent_in_log_mode(): void
    {
        config(['mail.default' => 'log']);
        Mail::fake();

        [$site, $user] = $this->createSiteWithUser();
        $connector = $this->createConnector($site);
        $this->createFailedDispatches($site, $connector, 3);

        $service = new AlertService();
        $service->checkConnectorHealth($connector);

        Mail::assertNothingSent();
    }

    public function test_alert_email_contains_correct_subject(): void
    {
        $site = Site::create([
            'name' => 'My Shop',
            'domain' => 'myshop.com',
            'token' => 'test-token-subject',
        ]);

        $connector = $this->createConnector($site);

        $alert = Alert::create([
            'site_id' => $site->id,
            'connector_id' => $connector->id,
            'type' => 'connector_failing',
            'severity' => 'critical',
            'title' => 'GA4 connector failing',
            'message' => 'Test message',
        ]);
        $alert->load(['site', 'connector']);

        $mailable = new AlertNotification($alert);

        $this->assertEquals('[CRITICAL] GA4 connector failing — My Shop', $mailable->envelope()->subject);
    }

    public function test_alert_email_renders_correctly(): void
    {
        $site = Site::create([
            'name' => 'Render Test',
            'domain' => 'render.test',
            'token' => 'test-token-render',
        ]);

        $connector = $this->createConnector($site);

        $alert = Alert::create([
            'site_id' => $site->id,
            'connector_id' => $connector->id,
            'type' => 'connector_failing',
            'severity' => 'warning',
            'title' => 'GA4 connector failing',
            'message' => 'GA4 has failed 3 times consecutively.',
        ]);
        $alert->load(['site', 'connector']);

        $mailable = new AlertNotification($alert);
        $html = $mailable->render();

        $this->assertStringContainsString('GA4 connector failing', $html);
        $this->assertStringContainsString('failed 3 times', $html);
        $this->assertStringContainsString('Render Test', $html);
        $this->assertStringContainsString('View in Dashboard', $html);
    }
}
