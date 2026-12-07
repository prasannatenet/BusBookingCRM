@extends('admin.layouts.app')

@section('title', 'Email Logs')

@section('content')
    <div class="mb-4"><h1 class="h3 mb-1">Email Logs</h1><p class="text-muted mb-0">Delivery state and safe diagnostics. SMTP credentials and raw server responses are never logged.</p></div>
    <form method="GET" class="admin-filter-bar card card-body mb-3"><div class="row g-2 align-items-end">
        <div class="col-md-2"><label class="form-label">Email type</label><select class="form-select" name="type"><option value="">All types</option>@foreach ($events as $event)<option value="{{ $event }}" @selected(request('type') === $event)>{{ str_replace('_', ' ', $event) }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label">Status</label><select class="form-select" name="status"><option value="">All statuses</option>@foreach ($statuses as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ str_replace('_', ' ', $status) }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label">Recipient email</label><input class="form-control" name="recipient" value="{{ request('recipient') }}"></div><div class="col-md-2"><label class="form-label">Booking reference</label><input class="form-control" name="booking" value="{{ request('booking') }}"></div>
        <div class="col-md-2"><label class="form-label">From</label><input class="form-control" name="date_from" type="date" value="{{ request('date_from') }}"></div><div class="col-md-2"><label class="form-label">To</label><input class="form-control" name="date_to" type="date" value="{{ request('date_to') }}"></div><div class="col-12"><button class="btn btn-primary btn-sm">Filter</button> <a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.email-logs.index') }}">Clear</a></div>
    </div></form>
    <div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Recipient</th><th>Template / Subject</th><th>Booking</th><th>Type</th><th>Status</th><th>Sent / Created</th><th></th></tr></thead><tbody>
        @forelse ($logs as $log)<tr><td>{{ $log->recipient_name ?: 'â€”' }}<div class="small text-muted">{{ $log->recipient_email }}</div></td><td>{{ $log->template?->name ?? 'Removed template' }}<div class="small text-muted">{{ $log->subject }}</div></td><td>@if ($log->booking)<a href="{{ route('admin.bookings.show', $log->booking) }}">{{ $log->booking->booking_reference }}</a>@else â€” @endif</td><td>{{ str_replace('_', ' ', $log->email_type) }}</td><td><span class="badge text-bg-{{ $log->status === 'sent' ? 'success' : ($log->status === 'failed' ? 'danger' : 'light') }}">{{ str_replace('_', ' ', $log->status) }}</span></td><td>{{ $log->sent_at?->format('d M Y H:i') ?? $log->created_at->format('d M Y H:i') }}</td><td><a href="{{ route('admin.email-logs.show', $log) }}">Details</a></td></tr>
        @empty<tr><td colspan="7" class="text-center text-muted py-4">No email logs match these filters.</td></tr>@endforelse
    </tbody></table></div><div class="card-body">{{ $logs->links() }}</div></div>
@endsection
