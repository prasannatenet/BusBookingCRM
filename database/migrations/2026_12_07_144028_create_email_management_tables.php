<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('smtp_configurations', function (Blueprint $table): void {
            $table->id();
            $table->string('host');
            $table->unsignedSmallInteger('port');
            $table->string('encryption', 16)->default('auto');
            $table->string('username')->nullable();
            $table->text('password')->nullable();
            $table->string('from_email');
            $table->string('from_name');
            $table->boolean('is_enabled')->default(false);
            $table->timestamp('last_tested_at')->nullable();
            $table->timestamp('last_successful_test_at')->nullable();
            $table->string('last_test_status', 32)->nullable();
            $table->timestamps();
        });

        Schema::create('email_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('event_type')->index();
            $table->string('subject');
            $table->string('heading');
            $table->longText('body_html');
            $table->text('footer_text')->nullable();
            $table->json('available_variables');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('email_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('recipient_email')->index();
            $table->string('recipient_name')->nullable();
            $table->foreignId('email_template_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained('booking_records')->nullOnDelete();
            $table->string('subject');
            $table->string('email_type')->index();
            $table->string('status', 40)->index();
            $table->string('idempotency_key')->nullable()->unique();
            $table->json('payload')->nullable();
            $table->text('failure_reason')->nullable();
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::create('email_notification_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('event_type')->unique();
            $table->boolean('is_enabled')->default(true);
            $table->json('settings')->nullable();
            $table->timestamps();
        });

        Schema::create('smtp_configuration_audits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->json('configuration_summary');
            $table->timestamps();
        });

        $now = now();
        $templates = [
            ['Booking Confirmation', 'booking-confirmation', 'booking_confirmed', 'Your Bus Booking is Confirmed – {{booking_reference}}', 'Your booking is confirmed', '<p>Hello {{customer_name}},</p><p>Your bus booking has been confirmed.</p><p><strong>Booking reference:</strong> {{booking_reference}}<br><strong>Tour:</strong> {{tour_name}}<br><strong>Journey date:</strong> {{tour_date}}<br><strong>Departure:</strong> {{departure_location}} at {{departure_time}}<br><strong>Destination:</strong> {{destination}}<br><strong>Boarding / dropping:</strong> {{boarding_point}} / {{dropping_point}}<br><strong>Passengers:</strong> {{passenger_count}}<br><strong>Seats:</strong> {{seat_numbers}}<br><strong>Total:</strong> {{total_amount}}<br><strong>Payment:</strong> {{payment_status}}</p><p>{{passenger_details}}</p><p><a href="{{ticket_download_url}}">View and print your ticket</a></p>'],
            ['Payment Failed', 'payment-failed', 'payment_failed', 'Payment Failed – Booking {{booking_reference}}', 'Payment could not be completed', '<p>Hello {{customer_name}},</p><p>We could not complete your payment. Your booking is not confirmed.</p><p>Booking {{booking_reference}} · {{tour_name}} · {{tour_date}}<br>Attempted amount: {{payment_amount}}<br>Payment method: {{payment_method}}<br>{{payment_failure_reason}}</p>'],
            ['Seat Booking Failed', 'seat-booking-failed', 'seat_booking_failed', 'Seat Booking Unsuccessful – {{booking_reference}}', 'Seat booking unsuccessful', '<p>Hello {{customer_name}},</p><p>We could not complete your seat booking for {{tour_name}}. Seats: {{seat_numbers}}</p><p>Please search available seats and try again.</p>'],
            ['Tour Reminder', 'tour-reminder', 'tour_reminder', 'Your Tour is Coming Up – {{tour_name}}', 'Your journey is coming up', '<p>Hello {{customer_name}},</p><p>Your tour {{tour_name}} departs on {{tour_date}} at {{departure_time}}. Please report at {{reporting_time}}.</p><p>Booking: {{booking_reference}}<br>Boarding: {{boarding_point}}<br>Dropping: {{dropping_point}}<br>Passengers: {{passenger_details}}<br>Seats: {{seat_numbers}}</p><p>{{important_instructions}}</p>'],
            ['Booking Cancellation', 'booking-cancellation', 'booking_cancelled', 'Booking Cancellation – {{booking_reference}}', 'Booking cancelled', '<p>Hello {{customer_name}},</p><p>Booking {{booking_reference}} for {{tour_name}} has been cancelled.</p><p>Cancellation reference: {{cancellation_reference}}<br>Refund status: {{payment_status}}</p>'],
            ['Refund Confirmation', 'refund-confirmation', 'refund_confirmed', 'Refund Confirmed – {{booking_reference}}', 'Your refund is confirmed', '<p>Hello {{customer_name}},</p><p>A refund of {{refund_amount}} for booking {{booking_reference}} has been confirmed.</p>'],
            ['Test Email', 'test-email', 'test_email', 'SMTP Configuration Test – {{company_name}}', 'Email delivery test', '<p>Hello,</p><p>This test email was sent successfully at {{test_timestamp}}.</p><p>{{company_name}}</p>'],
        ];
        foreach ($templates as [$name, $slug, $event, $subject, $heading, $body]) {
            $eventVariables = match ($event) {
                'booking_confirmed' => ['customer_name', 'customer_email', 'company_name', 'company_email', 'support_phone', 'booking_reference', 'booking_date', 'booking_status', 'total_amount', 'payment_status', 'tour_name', 'tour_date', 'departure_time', 'departure_location', 'destination', 'boarding_point', 'dropping_point', 'passenger_details', 'seat_numbers', 'passenger_count', 'ticket_download_url', 'qr_code_url'],
                'payment_failed' => ['customer_name', 'customer_email', 'company_email', 'support_phone', 'booking_reference', 'tour_name', 'tour_date', 'payment_amount', 'payment_method', 'payment_failure_reason'],
                'seat_booking_failed' => ['customer_name', 'customer_email', 'company_email', 'support_phone', 'tour_name', 'tour_date', 'departure_location', 'destination', 'seat_numbers', 'payment_failure_reason'],
                'tour_reminder' => ['customer_name', 'customer_email', 'company_email', 'support_phone', 'booking_reference', 'tour_name', 'tour_date', 'departure_time', 'arrival_time', 'departure_location', 'destination', 'boarding_point', 'dropping_point', 'passenger_details', 'seat_numbers', 'passenger_count', 'ticket_download_url', 'qr_code_url', 'days_until_tour', 'reporting_time', 'important_instructions'],
                'booking_cancelled' => ['customer_name', 'customer_email', 'company_email', 'support_phone', 'booking_reference', 'tour_name', 'cancellation_reference', 'payment_status'],
                'refund_confirmed' => ['customer_name', 'customer_email', 'company_email', 'support_phone', 'booking_reference', 'refund_amount'],
                default => ['company_name', 'company_email', 'test_timestamp'],
            };
            DB::table('email_templates')->insert(['name' => $name, 'slug' => $slug, 'event_type' => $event, 'subject' => $subject, 'heading' => $heading, 'body_html' => $body, 'footer_text' => 'For assistance, contact {{company_email}} or {{support_phone}}.', 'available_variables' => json_encode(array_values(array_unique(array_merge($eventVariables, $event === 'test_email' ? [] : ['current_year'])))), 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
            DB::table('email_notification_settings')->insert(['event_type' => $event, 'is_enabled' => true, 'settings' => json_encode($event === 'tour_reminder' ? ['hours_before' => 48, 'timezone' => config('app.timezone'), 'retry_attempts' => 3, 'queue_enabled' => true] : ['retry_attempts' => 3, 'queue_enabled' => true]), 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('email_notification_settings');
        Schema::dropIfExists('smtp_configuration_audits');
        Schema::dropIfExists('email_logs');
        Schema::dropIfExists('email_templates');
        Schema::dropIfExists('smtp_configurations');
    }
};
