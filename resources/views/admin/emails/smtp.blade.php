@extends('admin.layouts.app')

@section('title', 'SMTP Configuration')

@section('content')
    <div class="d-flex justify-content-between align-items-start gap-3 mb-4"><div><h1 class="h3 mb-1">SMTP Configuration</h1><p class="text-muted mb-0">Credentials are stored encrypted. The password is never sent back to this page.</p></div><a class="btn btn-outline-secondary" href="{{ route('admin.email-management.index') }}">Back to email dashboard</a></div>
    <div class="card mb-4"><div class="card-header fw-semibold">Mail server settings</div><div class="card-body">
        <form method="POST" action="{{ route('admin.email-management.smtp.update') }}" class="row g-3">@csrf @method('PUT')
            <div class="col-md-8"><label class="form-label" for="host">SMTP Host</label><input id="host" class="form-control" name="host" required maxlength="255" value="{{ old('host', $smtp?->host) }}" placeholder="smtp.gmail.com"></div>
            <div class="col-md-4"><label class="form-label" for="port">SMTP Port</label><input id="port" class="form-control" name="port" type="number" min="1" max="65535" required value="{{ old('port', $smtp?->port ?? 587) }}"></div>
            <div class="col-md-4"><label class="form-label" for="encryption">Encryption</label><select id="encryption" class="form-select" name="encryption" required><option value="auto" @selected(old('encryption', $smtp?->encryption ?? 'auto') === 'auto')>None / Auto</option><option value="starttls" @selected(old('encryption', $smtp?->encryption) === 'starttls')>STARTTLS</option><option value="ssl" @selected(old('encryption', $smtp?->encryption) === 'ssl')>SSL/TLS</option></select><div class="form-text">Auto uses SSL/TLS on port 465 and STARTTLS where the server advertises it.</div></div>
            <div class="col-md-4"><label class="form-label" for="username">SMTP Username</label><input id="username" class="form-control" name="username" value="{{ old('username', $smtp?->username) }}" autocomplete="off"></div>
            <div class="col-md-4"><label class="form-label" for="password">SMTP Password</label><input id="password" class="form-control" name="password" type="password" autocomplete="new-password" {{ $smtp ? '' : 'required' }} placeholder="{{ $smtp?->password ? 'Saved — leave blank to keep current password' : 'Enter SMTP password' }}"><div class="form-text">{{ $smtp?->password ? 'A password is saved. Enter a new value only to replace it.' : 'Required for the first configuration.' }}</div></div>
            <div class="col-md-6"><label class="form-label" for="from_email">From Email</label><input id="from_email" class="form-control" name="from_email" type="email" required value="{{ old('from_email', $smtp?->from_email) }}" placeholder="bookings@example.com"></div>
            <div class="col-md-6"><label class="form-label" for="from_name">From Name</label><input id="from_name" class="form-control" name="from_name" required value="{{ old('from_name', $smtp?->from_name ?? config('app.name')) }}" placeholder="Bus Booking Team"></div>
            <div class="col-12"><div class="form-check"><input class="form-check-input" id="is_enabled" name="is_enabled" type="checkbox" value="1" @checked(old('is_enabled', $smtp?->is_enabled ?? false))><label class="form-check-label" for="is_enabled">Enable outgoing email service</label></div></div>
            <div class="col-12 d-flex gap-2"><button class="btn btn-primary" type="submit">Save Configuration</button></div>
        </form>
    </div></div>
    <div class="card"><div class="card-header fw-semibold">Connection and delivery tests</div><div class="card-body"><p class="text-muted">Status: <strong>{{ $smtp?->is_enabled ? 'Enabled' : 'Disabled' }}</strong> · Last successful test: {{ $smtp?->last_successful_test_at?->format('d M Y H:i') ?? 'Never' }} · Last result: {{ $smtp?->last_test_status ?? 'Not tested' }}</p><div class="d-flex flex-wrap gap-3 align-items-end">
        <form method="POST" action="{{ route('admin.email-management.smtp.test-connection') }}">@csrf<button class="btn btn-outline-primary" type="submit">Test SMTP Connection</button></form>
        <form method="POST" action="{{ route('admin.email-management.smtp.test-email') }}" class="d-flex flex-wrap gap-2 align-items-end">@csrf<div><label class="form-label" for="test_recipient_email">Test Recipient Email</label><input class="form-control" id="test_recipient_email" type="email" name="test_recipient_email" value="{{ old('test_recipient_email') }}" required></div><button class="btn btn-primary" type="submit">Send Test Email</button></form>
        @if ($smtp?->is_enabled)<form method="POST" action="{{ route('admin.email-management.smtp.disable') }}">@csrf<button class="btn btn-outline-danger" type="submit">Disable Email Service</button></form>@endif
    </div><div class="form-text mt-3">Connection testing verifies server connectivity and authentication. A test email verifies an actual delivery attempt.</div></div></div>
@endsection
