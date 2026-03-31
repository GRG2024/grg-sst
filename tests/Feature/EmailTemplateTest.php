<?php

namespace Tests\Feature;

use App\Mail\AlertNotification;
use App\Mail\SetupInstructions;
use App\Models\Alert;
use App\Models\Connector;
use App\Models\EmailTemplate;
use App\Models\Site;
use App\Models\User;
use App\Connectors\GA4Connector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmailTemplateTest extends TestCase
{
    use RefreshDatabase;

    private function createAuthenticatedUser(): User
    {
        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
        ]);

        $this->actingAs($user);

        return $user;
    }

    private function createSite(?User $user = null): Site
    {
        $site = Site::create([
            'name' => 'Template Test Site',
            'domain' => 'template-test.example.com',
            'token' => 'test-token-templates',
        ]);

        if ($user) {
            $site->users()->attach($user);
        }

        return $site;
    }

    public function test_returns_defaults_when_no_custom_template_exists(): void
    {
        $site = $this->createSite();
        $template = EmailTemplate::getForSite($site->id, 'alert_notification');

        $this->assertFalse($template->exists);
        $this->assertStringContainsString('{severity}', $template->subject);
        $this->assertStringContainsString('{site_name}', $template->intro_text);
    }

    public function test_returns_custom_template_when_saved(): void
    {
        $site = $this->createSite();

        EmailTemplate::create([
            'site_id' => $site->id,
            'type' => 'alert_notification',
            'subject' => 'Custom: {alert_title}',
            'intro_text' => 'Custom intro for {site_name}',
            'body_text' => 'Custom body: {alert_message}',
            'footer_text' => 'Custom footer',
        ]);

        $template = EmailTemplate::getForSite($site->id, 'alert_notification');

        $this->assertTrue($template->exists);
        $this->assertEquals('Custom: {alert_title}', $template->subject);
    }

    public function test_render_replaces_placeholders(): void
    {
        $result = EmailTemplate::render('Hello {name}, welcome to {site}!', [
            'name' => 'John',
            'site' => 'My Shop',
        ]);

        $this->assertEquals('Hello John, welcome to My Shop!', $result);
    }

    public function test_alert_email_uses_custom_template(): void
    {
        $site = $this->createSite();

        $connector = Connector::create([
            'site_id' => $site->id,
            'name' => 'GA4',
            'slug' => 'ga4',
            'driver' => GA4Connector::class,
            'connector_settings' => ['measurement_id' => 'G-X', 'api_secret' => 's'],
            'is_active' => true,
        ]);

        EmailTemplate::create([
            'site_id' => $site->id,
            'type' => 'alert_notification',
            'subject' => 'CUSTOM ALERT: {alert_title}',
            'intro_text' => 'Custom intro for {site_name}',
            'body_text' => 'The connector {connector_name} has issues.',
            'footer_text' => 'Custom footer text here.',
        ]);

        $alert = Alert::create([
            'site_id' => $site->id,
            'connector_id' => $connector->id,
            'type' => 'connector_failing',
            'severity' => 'critical',
            'title' => 'GA4 failing',
            'message' => 'Failed 5 times',
        ]);
        $alert->load(['site', 'connector']);

        $mailable = new AlertNotification($alert);

        $this->assertEquals('CUSTOM ALERT: GA4 failing', $mailable->envelope()->subject);

        $html = $mailable->render();
        $this->assertStringContainsString('Custom intro for Template Test Site', $html);
        $this->assertStringContainsString('The connector GA4 has issues.', $html);
        $this->assertStringContainsString('Custom footer text here.', $html);
    }

    public function test_setup_instructions_uses_custom_template(): void
    {
        $site = $this->createSite();

        EmailTemplate::create([
            'site_id' => $site->id,
            'type' => 'setup_instructions',
            'subject' => 'Welkom bij {site_name}',
            'intro_text' => 'Beste {recipient_name}, hier zijn je instructies.',
            'body_text' => 'Installeer het pixel script op {site_domain}.',
            'footer_text' => 'Groeten van het team.',
        ]);

        $mailable = new SetupInstructions($site, 'Pieter', false);

        $this->assertEquals('Welkom bij Template Test Site', $mailable->envelope()->subject);

        $html = $mailable->render();
        $this->assertStringContainsString('Beste Pieter, hier zijn je instructies.', $html);
        $this->assertStringContainsString('Installeer het pixel script op template-test.example.com.', $html);
        $this->assertStringContainsString('Groeten van het team.', $html);
    }

    public function test_admin_can_update_template(): void
    {
        $user = $this->createAuthenticatedUser();
        $site = $this->createSite($user);

        session(['admin_site_id' => $site->id]);

        $response = $this->put(route('admin.email-templates.update', 'alert_notification'), [
            'subject' => 'Custom Subject: {alert_title}',
            'intro_text' => 'Custom intro',
            'body_text' => 'Custom body',
            'footer_text' => 'Custom footer',
        ]);

        $response->assertRedirect(route('admin.email-templates.index'));

        $this->assertDatabaseHas('email_templates', [
            'site_id' => $site->id,
            'type' => 'alert_notification',
            'subject' => 'Custom Subject: {alert_title}',
        ]);
    }

    public function test_admin_can_reset_template(): void
    {
        $user = $this->createAuthenticatedUser();
        $site = $this->createSite($user);

        EmailTemplate::create([
            'site_id' => $site->id,
            'type' => 'alert_notification',
            'subject' => 'Custom',
            'intro_text' => 'Custom',
            'body_text' => 'Custom',
        ]);

        session(['admin_site_id' => $site->id]);

        $response = $this->delete(route('admin.email-templates.reset', 'alert_notification'));

        $response->assertRedirect(route('admin.email-templates.index'));

        $this->assertDatabaseMissing('email_templates', [
            'site_id' => $site->id,
            'type' => 'alert_notification',
        ]);
    }
}
