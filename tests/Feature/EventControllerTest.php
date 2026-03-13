<?php

namespace Tests\Feature;

use App\Jobs\ProcessEventJob;
use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class EventControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_stores_event_and_dispatches_job(): void
    {
        Queue::fake();

        $response = $this->postJson('/api/events', [
            'event_name' => 'page_view',
            'client_id' => 'GA1.1.123456789',
            'properties' => ['page' => '/home'],
        ]);

        $response->assertStatus(202)
            ->assertJsonStructure(['status', 'uuid']);

        $this->assertDatabaseCount('events', 1);

        $event = Event::first();
        $this->assertEquals('page_view', $event->event_name);
        $this->assertEquals('pixel', $event->source);

        Queue::assertPushed(ProcessEventJob::class, function ($job) use ($event) {
            return $job->event->id === $event->id;
        });
    }

    public function test_rejects_invalid_payload(): void
    {
        $response = $this->postJson('/api/events', [
            'properties' => ['page' => '/home'],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['event_name', 'client_id']);
    }

    public function test_hashes_pii_before_storing(): void
    {
        Queue::fake();

        $email = 'test@example.com';

        $response = $this->postJson('/api/events', [
            'event_name' => 'purchase',
            'client_id' => 'GA1.1.123456789',
            'user_data' => [
                'email' => $email,
                'phone' => '+31612345678',
            ],
        ]);

        $response->assertStatus(202);

        $event = Event::first();

        // Raw email must NOT be in the payload
        $this->assertStringNotContainsString($email, json_encode($event->payload));

        // Hashed email should be present
        $expectedHash = hash('sha256', strtolower(trim($email)));
        $this->assertEquals($expectedHash, $event->payload['user_data']['email']);

        // IP and UA should be hashed
        $this->assertNotNull($event->ip_hash);
        $this->assertNotNull($event->ua_hash);
    }
}
