<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendDynamicEmailJob;
use App\Mail\DynamicEmail;
use App\Models\CompanyProfile;
use App\Models\EmailLog;
use App\Models\EmailNotificationSetting;
use App\Models\EmailTemplate;
use App\Models\SmtpConfiguration;
use App\Services\EmailConfigurationService;
use App\Services\EmailNotificationService;
use App\Services\EmailTemplateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class EmailManagementController extends Controller
{
    public function dashboard(): View
    {
        return view('admin.emails.dashboard', [
            'smtp' => SmtpConfiguration::query()->first(),
            'counts' => [
                'sent' => EmailLog::query()->where('status', 'sent')->count(),
                'failed' => EmailLog::query()->where('status', 'failed')->count(),
                'pending' => EmailLog::query()->whereIn('status', ['queued', 'retrying'])->count(),
                'skipped' => EmailLog::query()->where('status', 'like', 'skipped%')->count(),
                'templates' => EmailTemplate::query()->count(),
            ],
            'recentLogs' => EmailLog::query()->with('template')->latest()->limit(8)->get(),
        ]);
    }

    public function smtp(): View
    {
        return view('admin.emails.smtp', ['smtp' => SmtpConfiguration::query()->first()]);
    }

    public function saveSmtp(Request $request): RedirectResponse
    {
        $existing = SmtpConfiguration::query()->first();
        $data = $request->validate([
            'host' => ['required', 'string', 'max:255'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'encryption' => ['required', Rule::in(['auto', 'starttls', 'ssl'])],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => [$existing ? 'nullable' : 'required', 'string', 'max:4096'],
            'from_email' => ['required', 'email', 'max:255'],
            'from_name' => ['required', 'string', 'max:255'],
            'is_enabled' => ['nullable', 'boolean'],
        ]);
        if (($data['encryption'] === 'ssl' && (int) $data['port'] === 587) || ($data['encryption'] === 'starttls' && (int) $data['port'] === 465)) {
            return back()->withErrors(['encryption' => 'The selected encryption does not match this SMTP port. Use SSL/TLS with port 465 or STARTTLS with port 587.'])->withInput();
        }
        $password = $data['password'] ?? null;
        unset($data['password']);
        $data['is_enabled'] = $request->boolean('is_enabled');
        $smtp = $existing ?? new SmtpConfiguration;
        $smtp->fill($data);
        if ($password !== null && $password !== '') {
            $smtp->password = $password;
        }
        $smtp->save();
        DB::table('smtp_configuration_audits')->insert([
            'user_id' => $request->user()->id,
            'action' => $existing ? 'updated' : 'created',
            'configuration_summary' => json_encode(['host' => $smtp->host, 'port' => $smtp->port, 'encryption' => $smtp->encryption, 'username' => $smtp->username, 'from_email' => $smtp->from_email, 'from_name' => $smtp->from_name, 'is_enabled' => $smtp->is_enabled]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'SMTP configuration saved. The password is encrypted and will not be shown here.');
    }

    public function testConnection(Request $request, EmailConfigurationService $configuration): RedirectResponse
    {
        try {
            $configuration->testConnection();
            SmtpConfiguration::query()->first()?->update(['last_tested_at' => now(), 'last_successful_test_at' => now(), 'last_test_status' => 'connected']);

            return back()->with('success', 'SMTP connection successful. This confirms connectivity, not inbox delivery.');
        } catch (Throwable $exception) {
            SmtpConfiguration::query()->first()?->update(['last_tested_at' => now(), 'last_test_status' => 'failed']);

            return back()->withErrors(['smtp' => 'Unable to connect to the SMTP server. Please verify the settings. ('.class_basename($exception).')']);
        }
    }

    public function sendTestEmail(Request $request, EmailConfigurationService $configuration, EmailTemplateService $renderer): RedirectResponse
    {
        $data = $request->validate(['test_recipient_email' => ['required', 'email', 'max:255']]);
        $template = EmailTemplate::query()->where('event_type', 'test_email')->firstOrFail();
        if (! $template->is_active) {
            return back()->withErrors(['smtp' => 'Activate the Test Email template before sending a test.']);
        }

        $recipient = $data['test_recipient_email'];
        $context = $this->companyContext('test_email') + ['test_timestamp' => now()->format('d M Y H:i T')];
        $rendered = $renderer->render($template, $context);
        $log = EmailLog::query()->create(['recipient_email' => $recipient, 'email_template_id' => $template->id, 'subject' => $rendered['subject'], 'email_type' => 'test_email', 'status' => 'queued', 'idempotency_key' => 'test:'.Str::uuid(), 'payload' => $context, 'queued_at' => now()]);

        try {
            if (! $configuration->apply()) {
                throw new \RuntimeException('SMTP is disabled or not configured.');
            }
            Mail::mailer('smtp')->to($recipient)->send(new DynamicEmail($rendered['subject'], $rendered['heading'], $rendered['body_html'], $rendered['footer_html']));
            $log->update(['status' => 'sent', 'sent_at' => now()]);
            SmtpConfiguration::query()->first()?->update(['last_tested_at' => now(), 'last_successful_test_at' => now(), 'last_test_status' => 'email_sent']);

            return back()->with('success', 'Test email sent successfully. Please check your inbox.');
        } catch (Throwable $exception) {
            $log->update(['status' => 'failed', 'failure_reason' => 'Test delivery failed ('.class_basename($exception).').']);
            SmtpConfiguration::query()->first()?->update(['last_tested_at' => now(), 'last_test_status' => 'failed']);

            return back()->withErrors(['smtp' => 'Unable to send the test email. Please verify the SMTP settings. ('.class_basename($exception).')']);
        }
    }

    public function disableSmtp(Request $request): RedirectResponse
    {
        $smtp = SmtpConfiguration::query()->first();
        if ($smtp) {
            $smtp->update(['is_enabled' => false]);
            DB::table('smtp_configuration_audits')->insert(['user_id' => $request->user()->id, 'action' => 'disabled', 'configuration_summary' => json_encode(['host' => $smtp->host, 'port' => $smtp->port]), 'created_at' => now(), 'updated_at' => now()]);
        }

        return back()->with('success', 'Email service disabled. Customer notifications will be safely skipped.');
    }

    public function templates(): View
    {
        return view('admin.emails.templates.index', ['templates' => EmailTemplate::query()->orderBy('name')->get()]);
    }

    public function createTemplate(EmailTemplateService $renderer): View
    {
        $events = app(EmailNotificationService::class)->events();

        return view('admin.emails.templates.form', ['template' => new EmailTemplate, 'events' => $events, 'variables' => [], 'variablesByEvent' => collect($events)->mapWithKeys(fn ($event) => [$event => $renderer->variablesForEvent($event)])->all()]);
    }

    public function storeTemplate(Request $request, EmailTemplateService $renderer): RedirectResponse
    {
        $data = $this->validateTemplate($request, $renderer);
        $data['body_html'] = $renderer->sanitize($data['body_html']);
        $data['footer_text'] = $renderer->sanitize($data['footer_text'] ?? '');
        EmailTemplate::query()->create($data);

        return redirect()->route('admin.email-templates.index')->with('success', 'Email template created.');
    }

    public function editTemplate(EmailTemplate $email_template): View
    {
        $renderer = app(EmailTemplateService::class);
        $events = app(EmailNotificationService::class)->events();

        return view('admin.emails.templates.form', ['template' => $email_template, 'events' => [$email_template->event_type], 'variables' => $email_template->available_variables, 'variablesByEvent' => collect($events)->mapWithKeys(fn ($event) => [$event => $renderer->variablesForEvent($event)])->all()]);
    }

    public function updateTemplate(Request $request, EmailTemplate $email_template, EmailTemplateService $renderer): RedirectResponse
    {
        $data = $this->validateTemplate($request, $renderer, $email_template);
        $data['body_html'] = $renderer->sanitize($data['body_html']);
        $data['footer_text'] = $renderer->sanitize($data['footer_text'] ?? '');
        $email_template->update($data);

        return redirect()->route('admin.email-templates.index')->with('success', 'Email template updated.');
    }

    public function toggleTemplate(EmailTemplate $email_template): RedirectResponse
    {
        $email_template->update(['is_active' => ! $email_template->is_active]);

        return back()->with('success', 'Template status updated.');
    }

    public function previewTemplate(EmailTemplate $email_template, EmailTemplateService $renderer): View
    {
        $sample = array_fill_keys($email_template->available_variables ?? [], 'Sample value');
        $sample = array_replace($sample, $this->companyContext($email_template->event_type) + ['customer_name' => 'Alex Morgan', 'booking_reference' => 'BK-SAMPLE123', 'tour_name' => 'Coastal Express', 'tour_date' => now()->addDays(4)->format('d M Y'), 'passenger_details' => 'Alex Morgan (seat A1)', 'seat_numbers' => 'A1', 'total_amount' => 'INR 1,200.00', 'test_timestamp' => now()->format('d M Y H:i T')]);

        return view('admin.emails.templates.preview', ['template' => $email_template, 'rendered' => $renderer->render($email_template, $sample)]);
    }

    public function sendTemplateTest(Request $request, EmailTemplate $email_template, EmailConfigurationService $configuration, EmailTemplateService $renderer): RedirectResponse
    {
        $data = $request->validate(['recipient_email' => ['required', 'email', 'max:255']]);
        if (! $email_template->is_active || ! $configuration->apply()) {
            return back()->withErrors(['email' => 'Activate the template and configure SMTP before testing.']);
        }
        $sample = array_fill_keys($email_template->available_variables ?? [], 'Sample value');
        $sample = array_replace($sample, $this->companyContext($email_template->event_type) + ['test_timestamp' => now()->format('d M Y H:i T')]);
        $rendered = $renderer->render($email_template, $sample);
        $log = EmailLog::query()->create(['recipient_email' => $data['recipient_email'], 'email_template_id' => $email_template->id, 'subject' => $rendered['subject'], 'email_type' => 'test_email', 'status' => 'queued', 'idempotency_key' => 'template-test:'.Str::uuid(), 'payload' => $sample, 'queued_at' => now()]);
        try {
            Mail::mailer('smtp')->to($data['recipient_email'])->send(new DynamicEmail($rendered['subject'], $rendered['heading'], $rendered['body_html'], $rendered['footer_html']));
        } catch (Throwable $exception) {
            $log->update(['status' => 'failed', 'failure_reason' => 'Test delivery failed ('.class_basename($exception).').']);

            return back()->withErrors(['email' => 'Unable to send the test email. ('.class_basename($exception).')']);
        }
        $log->update(['status' => 'sent', 'sent_at' => now()]);

        return back()->with('success', 'Test email sent successfully. Please check the recipient inbox.');
    }

    public function logs(Request $request): View
    {
        $request->validate(['date_from' => ['nullable', 'date'], 'date_to' => ['nullable', 'date', 'after_or_equal:date_from']]);
        $logs = EmailLog::query()->with(['template', 'booking'])->when($request->filled('type'), fn ($query) => $query->where('email_type', $request->string('type')->toString()))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->when($request->filled('recipient'), fn ($query) => $query->where('recipient_email', 'like', '%'.$request->string('recipient')->toString().'%'))
            ->when($request->filled('booking'), fn ($query) => $query->whereHas('booking', fn ($booking) => $booking->where('booking_reference', 'like', '%'.$request->string('booking')->toString().'%')))
            ->when($request->filled('date_from'), fn ($query) => $query->whereDate('created_at', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($query) => $query->whereDate('created_at', '<=', $request->date_to))
            ->latest()->paginate(25)->withQueryString();

        return view('admin.emails.logs', ['logs' => $logs, 'events' => app(EmailNotificationService::class)->events(), 'statuses' => ['queued', 'retrying', 'sent', 'failed', 'skipped', 'skipped_smtp_not_configured', 'skipped_notification_disabled', 'skipped_template_inactive']]);
    }

    public function showLog(EmailLog $emailLog): View
    {
        return view('admin.emails.log', ['log' => $emailLog->load(['template', 'booking'])]);
    }

    public function retryLog(EmailLog $emailLog): RedirectResponse
    {
        abort_unless($emailLog->status === 'failed', 409);
        $emailLog->update(['status' => 'queued', 'failure_reason' => null, 'queued_at' => now()]);
        $maxTries = (int) (app(EmailNotificationService::class)->setting($emailLog->email_type)?->settings['retry_attempts'] ?? 3);
        SendDynamicEmailJob::dispatch($emailLog->id, $maxTries)->afterCommit();

        return back()->with('success', 'Failed email queued for retry.');
    }

    public function settings(EmailNotificationService $notifications): View
    {
        foreach ($notifications->events() as $event) {
            EmailNotificationSetting::query()->firstOrCreate(['event_type' => $event], ['is_enabled' => true, 'settings' => ['hours_before' => 48, 'timezone' => config('app.timezone'), 'retry_attempts' => 3, 'queue_enabled' => true]]);
        }

        return view('admin.emails.settings', ['settings' => EmailNotificationSetting::query()->orderBy('event_type')->get(), 'events' => $notifications->events(), 'timezones' => timezone_identifiers_list()]);
    }

    public function updateSettings(Request $request, EmailNotificationService $notifications): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => ['nullable', 'array'],
            'enabled.*' => ['boolean'],
            'queue_enabled' => ['nullable', 'array'],
            'queue_enabled.*' => ['boolean'],
            'retry_attempts' => ['required', 'integer', 'between:1,5'],
            'hours_before' => ['required', 'integer', 'between:1,720'],
            'timezone' => ['required', Rule::in(timezone_identifiers_list())],
            'support_phone' => ['nullable', 'string', 'max:30'],
        ]);
        foreach ($notifications->events() as $event) {
            EmailNotificationSetting::query()->updateOrCreate(['event_type' => $event], [
                'is_enabled' => (bool) ($data['enabled'][$event] ?? false),
                'settings' => ['hours_before' => $data['hours_before'], 'timezone' => $data['timezone'], 'retry_attempts' => $data['retry_attempts'], 'queue_enabled' => (bool) ($data['queue_enabled'][$event] ?? false), 'support_phone' => $data['support_phone'] ?? ''],
            ]);
        }

        return back()->with('success', 'Automated email settings saved.');
    }

    private function companyContext(string $eventType): array
    {
        $profile = CompanyProfile::query()->first();
        $legacySupportPhone = app(EmailNotificationService::class)->setting($eventType)?->settings['support_phone'] ?? '';

        return [
            'company_name' => $profile?->company_name ?? config('app.name'),
            'company_email' => $profile?->email ?? (string) (SmtpConfiguration::query()->value('from_email') ?? config('mail.from.address', '')),
            'support_phone' => $profile?->mobile_number ?? (string) $legacySupportPhone,
        ];
    }

    private function validateTemplate(Request $request, EmailTemplateService $renderer, ?EmailTemplate $template = null): array
    {
        $events = app(EmailNotificationService::class)->events();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'alpha_dash', 'max:120', Rule::unique('email_templates', 'slug')->ignore($template?->id)],
            'event_type' => ['required', Rule::in($events)],
            'subject' => ['required', 'string', 'max:255'],
            'heading' => ['required', 'string', 'max:180'],
            'body_html' => ['required', 'string', 'max:50000'],
            'footer_text' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $variables = $renderer->variablesForEvent($data['event_type']);
        $unknownVariables = [];
        foreach (['subject', 'heading', 'body_html', 'footer_text'] as $field) {
            $unknown = $renderer->unknownVariables((string) ($data[$field] ?? ''), $variables);
            if ($unknown !== []) {
                $unknownVariables[$field] = 'Unknown template variable(s): '.implode(', ', $unknown);
            }
        }
        if ($unknownVariables !== []) {
            throw ValidationException::withMessages($unknownVariables);
        }
        $data['available_variables'] = $variables;
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
