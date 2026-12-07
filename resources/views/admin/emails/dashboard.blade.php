@extends('admin.layouts.app')

@section('title', 'Email Dashboard')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><h1 class="h3 mb-1">Email Management</h1><p class="text-muted mb-0">SMTP delivery, reusable templates, and booking notifications.</p></div>
        <a class="btn btn-primary" href="{{ route('admin.email-management.smtp') }}">Configure SMTP</a>
    </div>
    <div class="row g-3 mb-4">
        @foreach ([['Sent', $counts['sent']], ['Pending / Retrying', $counts['pending']], ['Failed', $counts['failed']], ['Skipped', $counts['skipped']], ['Templates', $counts['templates']]] as [$label, $value])
            <div class="col-6 col-xl"><div class="card h-100"><div class="card-body"><div class="small text-muted">{{ $label }}</div><div class="fs-3 fw-semibold">{{ $value }}</div></div></div></div>
        @endforeach
    </div>
    <div class="card mb-4"><div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div><div class="fw-semibold">SMTP service</div><div class="text-muted small">{{ $smtp?->host ?? 'Not configured' }}{{ $smtp ? ':'.$smtp->port.' · From '.$smtp->from_email : '' }}</div></div>
        <span class="badge text-bg-{{ $smtp?->is_enabled ? 'success' : 'secondary' }}">{{ $smtp?->is_enabled ? 'Enabled' : 'Disabled' }}</span>
        <div class="small text-muted">Last successful test: {{ $smtp?->last_successful_test_at?->format('d M Y H:i') ?? 'Never' }} · Last result: {{ $smtp?->last_test_status ? str_replace('_', ' ', $smtp->last_test_status) : 'Not tested' }}</div>
    </div></div>
    <div class="card"><div class="card-header d-flex justify-content-between align-items-center"><strong>Recent email activity</strong><a href="{{ route('admin.email-logs.index') }}">View all logs</a></div><div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>Recipient</th><th>Template</th><th>Type</th><th>Status</th><th>Created</th><th></th></tr></thead><tbody>
        @forelse ($recentLogs as $log)<tr><td>{{ $log->recipient_name ?: $log->recipient_email }}<div class="small text-muted">{{ $log->recipient_email }}</div></td><td>{{ $log->template?->name ?? 'Removed template' }}</td><td>{{ str_replace('_', ' ', $log->email_type) }}</td><td><span class="badge text-bg-light">{{ str_replace('_', ' ', $log->status) }}</span></td><td>{{ $log->created_at->format('d M Y H:i') }}</td><td><a href="{{ route('admin.email-logs.show', $log) }}">View</a></td></tr>
        @empty<tr><td colspan="6" class="text-center text-muted py-4">No email activity yet.</td></tr>@endforelse
    </tbody></table></div></div>
@endsection
