<?php

namespace Tests\Feature;

use App\Connectors\GoogleAdsConnector;
use App\Connectors\MetaConnector;
use App\Jobs\ProcessEventJob;
use App\Models\Connector;
use App\Models\Event;
use App\Models\EventDispatch;
use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class LeadStagesTest extends TestCase
{
    use RefreshDatabase;

    private const LEAD_ID = '01JD3X5V7Q9ZB2M4N6P8R0T1WY';

    private function site(): Site
    {
        return Site::create([
            'name' => 'Lead Site',
            'domain' => 'leads.example.com',
            'token' => 'lead-site-token',
            'is_active' => true,
        ]);
    }

    private function googleAds(Site $site, array $settings = []): Connector
    {
        return Connector::create([
            'site_id' => $site->id,
            'name' => 'Google Ads',
            'slug' => 'google-ads',
            'driver' => GoogleAdsConnector::class,
            'is_active' => true,
            'connector_settings' => array_merge([
                'customer_id' => '123-456-7890',
                'conversion_action_id' => '111',
                'qualified_conversion_action_id' => '222',
                'won_conversion_action_id' => '333',
                'developer_token' => 'dev-token',
                'oauth_client_id' => 'client-id',
                'oauth_client_secret' => 'client-secret',
                'oauth_refresh_token' => 'refresh-token',
            ], $settings),
        ]);
    }

    private function meta(Site $site): Connector
    {
        return Connector::create([
            'site_id' => $site->id,
            'name' => 'Meta',
            'slug' => 'meta',
            'driver' => MetaConnector::class,
            'is_active' => true,
            'connector_settings' => ['pixel_id' => '123456789', 'access_token' => 'meta-token'],
        ]);
    }

    private function event(Site $site, string $name, array $userData = [], array $properties = []): Event
    {
        return Event::create([
            'uuid' => Str::uuid()->toString(),
            'site_id' => $site->id,
            'event_name' => $name,
            'external_id' => self::LEAD_ID,
            'client_id' => 'GA1.1.123456789',
            'source' => 'server',
            'payload' => [
                'properties' => array_merge(['value' => 4850, 'currency' => 'EUR'], $properties),
                'user_data' => array_merge([
                    'gclid' => 'test-gclid',
                    'email' => hash('sha256', 'lead@example.com'),
                ], $userData),
            ],
            'received_at' => now(),
        ]);
    }

    private function fakeGoogle(): void
    {
        Cache::flush();
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'access-token']),
            'googleads.googleapis.com/*' => Http::response(['results' => [[]]]),
        ]);
    }

    private function sentToGoogleAds(callable $check): void
    {
        Http::assertSent(fn ($request) => str_contains($request->url(), 'googleads.googleapis.com')
            && $check($request['conversions'][0]));
    }

    public function test_google_ads_reports_a_won_lead_on_its_own_conversion_action(): void
    {
        $site = $this->site();
        $this->fakeGoogle();

        $result = (new GoogleAdsConnector($this->googleAds($site)))->send($this->event($site, 'close_convert_lead'));

        $this->assertSame('sent', $result->status);
        $this->sentToGoogleAds(fn ($conversion) => $conversion['conversionAction'] === 'customers/1234567890/conversionActions/333'
            && $conversion['conversionValue'] === 4850.0
            && $conversion['orderId'] === self::LEAD_ID);
    }

    public function test_google_ads_reports_a_qualified_lead_on_its_own_conversion_action(): void
    {
        $site = $this->site();
        $this->fakeGoogle();

        (new GoogleAdsConnector($this->googleAds($site)))->send($this->event($site, 'qualify_lead'));

        $this->sentToGoogleAds(fn ($conversion) => str_ends_with($conversion['conversionAction'], '/222'));
    }

    public function test_google_ads_skips_a_lead_stage_without_a_conversion_action(): void
    {
        $site = $this->site();
        $this->fakeGoogle();
        $connector = $this->googleAds($site, ['won_conversion_action_id' => '']);

        $result = (new GoogleAdsConnector($connector))->send($this->event($site, 'close_convert_lead'));

        $this->assertSame('skipped', $result->status);
        Http::assertNothingSent();
    }

    public function test_google_ads_keeps_a_new_lead_on_the_default_conversion_action(): void
    {
        $site = $this->site();
        $this->fakeGoogle();

        (new GoogleAdsConnector($this->googleAds($site)))->send($this->event($site, 'generate_lead'));

        $this->sentToGoogleAds(fn ($conversion) => str_ends_with($conversion['conversionAction'], '/111'));
    }

    public function test_google_ads_sends_the_hashed_email_and_phone_with_the_conversion(): void
    {
        $site = $this->site();
        $this->fakeGoogle();
        $phone = hash('sha256', '+31612345678');

        (new GoogleAdsConnector($this->googleAds($site)))->send($this->event($site, 'qualify_lead', ['phone' => $phone]));

        $this->sentToGoogleAds(fn ($conversion) => $conversion['userIdentifiers'] === [
            ['hashedEmail' => hash('sha256', 'lead@example.com')],
            ['hashedPhoneNumber' => $phone],
        ]);
    }

    public function test_google_ads_sends_a_lead_without_click_id_when_it_has_an_email(): void
    {
        $site = $this->site();
        $this->fakeGoogle();

        $result = (new GoogleAdsConnector($this->googleAds($site)))->send($this->event($site, 'qualify_lead', ['gclid' => null]));

        $this->assertSame('sent', $result->status);
        $this->sentToGoogleAds(fn ($conversion) => ! isset($conversion['gclid']) && isset($conversion['userIdentifiers']));
    }

    public function test_meta_reports_a_lead_stage_as_a_crm_event(): void
    {
        $site = $this->site();
        Http::fake(['graph.facebook.com/*' => Http::response(['events_received' => 1])]);

        $result = (new MetaConnector($this->meta($site)))->send($this->event($site, 'close_convert_lead'));

        $this->assertSame('sent', $result->status);
        Http::assertSent(function ($request) {
            $data = $request['data'][0];

            return $data['event_name'] === 'ConvertedLead'
                && $data['action_source'] === 'system_generated'
                && $data['event_id'] === self::LEAD_ID
                && $data['custom_data']['event_source'] === 'crm'
                && $data['custom_data']['lead_event_source'] === 'GRG SST'
                && $data['custom_data']['value'] === 4850;
        });
    }

    public function test_meta_names_a_qualified_lead(): void
    {
        $site = $this->site();
        Http::fake(['graph.facebook.com/*' => Http::response(['events_received' => 1])]);

        (new MetaConnector($this->meta($site)))->send($this->event($site, 'qualify_lead'));

        Http::assertSent(fn ($request) => $request['data'][0]['event_name'] === 'QualifiedLead');
    }

    public function test_meta_keeps_a_new_lead_a_website_event_with_its_event_id(): void
    {
        $site = $this->site();
        Http::fake(['graph.facebook.com/*' => Http::response(['events_received' => 1])]);

        (new MetaConnector($this->meta($site)))->send($this->event($site, 'generate_lead'));

        Http::assertSent(fn ($request) => $request['data'][0]['event_name'] === 'Lead'
            && $request['data'][0]['action_source'] === 'website'
            && $request['data'][0]['event_id'] === self::LEAD_ID
            && ! isset($request['data'][0]['custom_data']['event_source']));
    }

    public function test_the_same_event_id_is_accepted_once(): void
    {
        Queue::fake();
        $site = $this->site();
        $body = [
            'event_name' => 'qualify_lead',
            'event_id' => self::LEAD_ID,
            'client_id' => 'GA1.1.123456789',
            'source' => 'server',
        ];

        $first = $this->postJson('/api/events', $body, ['X-Site-Token' => $site->token]);
        $second = $this->postJson('/api/events', $body, ['X-Site-Token' => $site->token]);

        $first->assertStatus(202);
        $second->assertStatus(200)->assertJson(['status' => 'duplicate', 'uuid' => $first->json('uuid')]);
        $this->assertDatabaseCount('events', 1);
        Queue::assertPushed(ProcessEventJob::class, 1);
    }

    public function test_each_stage_of_one_lead_is_its_own_event(): void
    {
        Queue::fake();
        $site = $this->site();

        foreach (['generate_lead', 'qualify_lead', 'close_convert_lead'] as $name) {
            $this->postJson('/api/events', [
                'event_name' => $name,
                'event_id' => self::LEAD_ID,
                'client_id' => 'GA1.1.123456789',
            ], ['X-Site-Token' => $site->token])->assertStatus(202);
        }

        $this->assertDatabaseCount('events', 3);
    }

    public function test_an_email_that_arrives_hashed_is_not_hashed_again(): void
    {
        Queue::fake();
        $site = $this->site();
        $hash = hash('sha256', 'lead@example.com');

        $this->postJson('/api/events', [
            'event_name' => 'generate_lead',
            'client_id' => 'GA1.1.123456789',
            'user_data' => ['email' => $hash, 'phone' => strtoupper($hash)],
        ], ['X-Site-Token' => $site->token])->assertStatus(202);

        $this->assertSame(['email' => $hash, 'phone' => $hash], Event::first()->payload['user_data']);
    }

    public function test_a_skipped_dispatch_is_recorded_and_raises_no_alert(): void
    {
        $site = $this->site();
        $this->fakeGoogle();
        $this->googleAds($site, ['won_conversion_action_id' => '']);

        ProcessEventJob::dispatchSync($this->event($site, 'close_convert_lead'));

        $this->assertSame('skipped', EventDispatch::first()->status);
        $this->assertDatabaseCount('alerts', 0);
    }
}
