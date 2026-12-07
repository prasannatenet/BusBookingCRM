@extends('admin.layouts.app')

@section('title', 'Email Log Details')

@section('content')
    <div class="d-flex justify-content-between align-items-start mb-4"><div><h1 class="h3 mb-1">Email Log Details</h1><p class="text-muted mb-0">{{ $log->subject }}</p></div><a class="btn btn-outline-secondary" href="{{ route('admin.email-logs.index') }}">Back to logs</a></div>
    <div class="card"><div class="card-body"><dl class="row mb-0"><dt class="col-sm-3">Recipient</dt><dd class="col-sm-9">{{ $log->recipient_name }} &lt;{{ $log->recipient_email }}&gt;</dd><dt class="col-sm-3">Template</dt><dd class="col-sm-9">{{ $log->template?->name ?? 'Removed template' }}</dd><dt class="col-sm-3">Event</dt><dd class="col-sm-9">{{ str_replace('_', ' ', $log->email_type) }}</dd><dt class="col-sm-3">Status</dt><dd class="col-sm-9">{{ str_replace('_', ' ', $log->status) }}</dd><dt class="col-sm-3">Created / queued</dt><dd class="col-sm-9">{{ $log->created_at->format('d M Y H:i:s') }} / {{ $log->queued_at?->format('d M Y H:i:s') ?? '—' }}</dd><dt class="col-sm-3">Sent</dt><dd class="col-sm-9">{{ $log->sent_at?->format('d M Y H:i:s') ?? '—' }}</dd><dt class="col-sm-3">Related booking</dt><dd class="col-sm-9">@if ($log->booking)<a href="{{ route('admin.bookings.show', $log->booking) }}">{{ $log->booking->booking_reference }}</a>@else — @endif</dd><dt class="col-sm-3">Safe failure detail</dt><dd class="col-sm-9">{{ $log->failure_reason ?? '—' }}</dd></dl>
        @if ($log->status === 'failed')<form method="POST" action="{{ route('admin.email-logs.retry', $log) }}" class="mt-3">@csrf<button class="btn btn-primary">Retry failed email</button></form>@endif
    </div></div>
@endsection
