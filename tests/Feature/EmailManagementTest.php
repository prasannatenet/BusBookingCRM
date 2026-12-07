<?php

namespace Tests\Feature;

use App\Jobs\SendDynamicEmailJob;
use App\Mail\DynamicEmail;
use App\Models\EmailTemplate;
use App\Models\Role;
use App\Models\Tour;
use App\Models\User;
use App\Services\EmailNotificationService;
use App\Services\EmailTemplateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class EmailManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_encrypted_smtp_credentials_without_exposing_the_password(): void
    {
        $admin = User::factory()->create(['role_id' => Role::query()->where('slug', 'admin')->value('id')]);
        $password = 'super-secret-smtp-password';

        $response = $this->actingAs($admin)->put(route('admin.email-management.smtp.update'), [
            'host' => 'smtp.example.com',
            'port' => 587,
            'encryption' => 'starttls',
            'username' => 'mailer@example.com',
            'password' => $password,
            'from_email' => 'bookings@example.com',
            'from_name' => 'Bus Booking Team',
            'is_enabled' => '1',
        ]);

        $response->assertRedirect()->assertSessionHasNoErrors();
        $encryptedPassword = DB::table('smtp_configurations')->value('password');
        $this->assertNotSame($password, $encryptedPassword);
        $this->assertSame($password, Crypt::decryptString($encryptedPassword));

        $this->get(route('admin.email-management.smtp'))->assertOk()->assertDontSee($password);
        $this->get(route('admin.email-management.index'))->assertOk()->assertSeeText('Email Management');
        $this->get(route('admin.email-templates.index'))->assertOk()->assertSeeText('Booking Confirmation');
        $this->get(route('admin.email-templates.create'))->assertOk()->assertSeeText('Available variables');
        $template = EmailTemplate::query()->where('event_type', 'test_email')->firstOrFail();
        $this->get(route('admin.email-templates.preview', $template))->assertOk();
        $this->get(route('admin.email-management.settings'))->assertOk()->assertSeeText('48 hours');
        $this->get(route('admin.email-logs.index'))->assertOk()->assertSeeText('Email Logs');

        Mail::fake();
        $this->post(route('admin.email-management.smtp.test-email'), ['test_recipient_email' => 'test-recipient@example.com'])
            ->assertRedirect()
            ->assertSessionHas('success', 'Test email sent successfully. Please check your inbox.');
        Mail::assertSent(DynamicEmail::class, 'test-recipient@example.com');
    }

    public function test_admin_can_create_safe_event_template_and_unknown_variables_are_rejected(): void
    {
        $admin = User::factory()->create(['role_id' => Role::query()->where('slug', 'admin')->value('id')]);

        $this->actingAs($admin)->post(route('admin.email-templates.store'), [
            'name' => 'Payment Follow-up',
            'slug' => 'payment-follow-up',
            'event_type' => 'payment_failed',
            'subject' => 'Payment failed for {{booking_reference}}',
            'heading' => 'Payment update',
            'body_html' => '<p>{{customer_name}}</p><script>alert(1)</script>',
            'footer_text' => 'Contact {{company_email}}',
            'is_active' => '1',
        ])->assertRedirect(route('admin.email-templates.index'));

        $template = EmailTemplate::query()->where('slug', 'payment-follow-up')->firstOrFail();
        $this->assertStringNotContainsString('<script', $template->body_html);
        $this->assertDatabaseHas('email_templates', ['slug' => 'payment-follow-up', 'event_type' => 'payment_failed']);

        $this->from(route('admin.email-templates.create'))->post(route('admin.email-templates.store'), [
            'name' => 'Invalid Variable',
            'slug' => 'invalid-variable',
            'event_type' => 'payment_failed',
            'subject' => 'Payment {{server_secret}}',
            'heading' => 'Payment update',
            'body_html' => '<p>Payment</p>',
            'footer_text' => '',
        ])->assertRedirect(route('admin.email-templates.create'))->assertSessionHasErrors('subject');
    }

    public function test_admin_routes_reject_guests(): void
    {
        $this->get(route('admin.email-management.smtp'))->assertRedirect(route('admin.login'));
    }

    public function test_notification_is_logged_as_skipped_without_smtp_and_not_queued(): void
    {
        Queue::fake([SendDynamicEmailJob::class]);
        $tour = new Tour(['tour_name' => 'Coastal Express', 'source' => 'Northport', 'destination' => 'Southport']);

        app(EmailNotificationService::class)->seatBookingFailed($tour, 'guest@example.com', 'Guest Rider', ['A1'], 'Selected seat unavailable.');

        $this->assertDatabaseHas('email_logs', ['recipient_email' => 'guest@example.com', 'email_type' => 'seat_booking_failed', 'status' => 'skipped_smtp_not_configured']);
        Queue::assertNotPushed(SendDynamicEmailJob::class);
    }

    public function test_template_rendering_escapes_values_and_removes_unsafe_markup(): void
    {
        $template = new EmailTemplate;
        $template->available_variables = ['customer_name'];
        $template->subject = 'Hello {{customer_name}}';
        $template->heading = 'Hello';
        $template->body_html = '<p>{{customer_name}}</p><script>alert(1)</script><a href="javascript:alert(2)">Bad link</a>';
        $template->footer_text = '';

        $rendered = app(EmailTemplateService::class)->render($template, ['customer_name' => '<b>unsafe</b>']);

        $this->assertStringContainsString('&lt;b&gt;unsafe&lt;/b&gt;', $rendered['body_html']);
        $this->assertStringNotContainsString('<script', $rendered['body_html']);
        $this->assertStringNotContainsString('javascript:', $rendered['body_html']);
    }
}
