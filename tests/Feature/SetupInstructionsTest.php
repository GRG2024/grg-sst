<?php

namespace Tests\Feature;

use App\Mail\SetupInstructions;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SetupInstructionsTest extends TestCase
{
    use RefreshDatabase;

    private function createAuthenticatedUser(string $role = 'super_admin'): User
    {
        $user = User::create([
            'name' => 'Test Admin',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'role' => $role,
        ]);

        $this->actingAs($user);

        return $user;
    }

    private function createSite(?User $user = null): Site
    {
        $site = Site::create([
            'name' => 'Setup Test Site',
            'domain' => 'setup-test.example.com',
            'token' => 'test-token-setup-instructions',
        ]);

        if ($user) {
            $site->users()->attach($user);
        }

        return $site;
    }

    public function test_setup_instructions_email_renders_with_pixel_snippet(): void
    {
        $site = $this->createSite();

        $mailable = new SetupInstructions($site, 'John Doe', false);
        $html = $mailable->render();

        $this->assertStringContainsString('John Doe', $html);
        $this->assertStringContainsString($site->token, $html);
        $this->assertStringContainsString('grg-sst.js', $html);
        $this->assertStringContainsString('Install the Tracking Pixel', $html);
        $this->assertStringContainsString('View Documentation', $html);
    }

    public function test_setup_instructions_email_includes_woocommerce_when_enabled(): void
    {
        $site = $this->createSite();

        $mailable = new SetupInstructions($site, 'Jane', true);
        $html = $mailable->render();

        $this->assertStringContainsString('WooCommerce Integration', $html);
        $this->assertStringContainsString('grg-sst-woocommerce.js', $html);
    }

    public function test_setup_instructions_email_excludes_woocommerce_when_disabled(): void
    {
        $site = $this->createSite();

        $mailable = new SetupInstructions($site, 'Jane', false);
        $html = $mailable->render();

        $this->assertStringNotContainsString('WooCommerce Integration', $html);
    }

    public function test_send_instructions_endpoint_sends_email(): void
    {
        Mail::fake();

        $user = $this->createAuthenticatedUser();
        $site = $this->createSite($user);

        $response = $this->post(route('admin.sites.send-instructions', $site), [
            'email' => 'client@example.com',
            'recipient_name' => 'Client Name',
            'include_woocommerce' => true,
        ]);

        $response->assertRedirect(route('admin.sites.index'));
        $response->assertSessionHas('success');

        Mail::assertSent(SetupInstructions::class, function ($mail) {
            return $mail->hasTo('client@example.com')
                && $mail->recipientName === 'Client Name'
                && $mail->includeWooCommerce === true;
        });
    }

    public function test_send_instructions_validates_email(): void
    {
        $user = $this->createAuthenticatedUser();
        $site = $this->createSite($user);

        $response = $this->post(route('admin.sites.send-instructions', $site), [
            'email' => 'not-an-email',
            'recipient_name' => 'Test',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_setup_instructions_subject_contains_site_name(): void
    {
        $site = $this->createSite();

        $mailable = new SetupInstructions($site, 'Test', false);

        $this->assertEquals(
            'GRG SST Setup Instructions — Setup Test Site',
            $mailable->envelope()->subject
        );
    }
}
