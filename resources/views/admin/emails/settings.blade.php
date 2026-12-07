@extends('admin.layouts.app')

@section('title', 'Automated Email Settings')

@section('content')
    <div class="mb-4"><h1 class="h3 mb-1">Automated Email Settings</h1><p class="text-muted mb-0">Turn events on or off independently. Disabled email delivery never blocks bookings or payments.</p></div>
    <form method="POST" action="{{ route('admin.email-management.settings.update') }}">@csrf @method('PUT')
        <div class="card mb-4"><div class="card-header fw-semibold">Notification events</div><div class="list-group list-group-flush">
            @foreach ($settings as $setting)<label class="list-group-item d-flex justify-content-between gap-3 align-items-center"><span>{{ str_replace('_', ' ', ucfirst($setting->event_type)) }}</span><span class="form-check form-switch mb-0"><input class="form-check-input" type="checkbox" role="switch" name="enabled[{{ $setting->event_type }}]" value="1" @checked($setting->is_enabled)></span></label>@endforeach
        </div></div>
        @php($reminder = $settings->firstWhere('event_type', 'tour_reminder'))
        @php($supportSettings = $settings->firstWhere('event_type', 'booking_confirmed'))
        <div class="card mb-4"><div class="card-header fw-semibold">Tour reminder and delivery</div><div class="card-body row g-3">
            <div class="col-md-4"><label class="form-label" for="hours_before">Hours before departure</label><input id="hours_before" class="form-control" type="number" min="1" max="720" name="hours_before" value="{{ old('hours_before', $reminder?->settings['hours_before'] ?? 48) }}" required><div class="form-text">Default: 48 hours. The scheduler checks every 15 minutes.</div></div>
            <div class="col-md-4"><label class="form-label" for="timezone">Reminder timezone</label><select id="timezone" class="form-select" name="timezone" required>@foreach ($timezones as $timezone)<option value="{{ $timezone }}" @selected(old('timezone', $reminder?->settings['timezone'] ?? config('app.timezone')) === $timezone)>{{ $timezone }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label" for="retry_attempts">Maximum retries</label><input id="retry_attempts" class="form-control" type="number" min="1" max="5" name="retry_attempts" value="{{ old('retry_attempts', $reminder?->settings['retry_attempts'] ?? 3) }}" required></div>
            <div class="col-md-6"><label class="form-label" for="support_phone">Customer support phone</label><input id="support_phone" class="form-control" name="support_phone" maxlength="30" value="{{ old('support_phone', $supportSettings?->settings['support_phone'] ?? '') }}" placeholder="+1 800 555 0100"><div class="form-text">Used when a template includes {{ chr(123).chr(123).'support_phone'.chr(125).chr(125) }}.</div></div>
            <div class="col-12"><div class="small fw-semibold mb-2">Queue sending</div><div class="row g-2">@foreach ($settings as $setting)<div class="col-sm-6 col-lg-4"><label class="form-check"><input class="form-check-input" type="checkbox" name="queue_enabled[{{ $setting->event_type }}]" value="1" @checked($setting->settings['queue_enabled'] ?? true)><span class="form-check-label">Queue {{ str_replace('_', ' ', $setting->event_type) }}</span></label></div>@endforeach</div></div>
        </div></div>
        <button class="btn btn-primary" type="submit">Save Automated Settings</button>
    </form>
@endsection
