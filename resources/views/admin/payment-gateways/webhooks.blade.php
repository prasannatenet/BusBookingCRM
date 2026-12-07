@extends('admin.layouts.app')
@section('title', 'Payment Webhook Logs')
@section('page-title', 'Payment Webhook Logs')
@section('content')
<div class="payment-page">
    <header class="payment-page-heading"><div><span class="payment-eyebrow">PAYMENT MANAGEMENT</span><h2>Webhook logs</h2><p>Inspect provider event signatures and processing outcomes.</p></div><div class="payment-heading-actions"><a class="btn btn-light" href="{{ route('admin.payment-transactions.index') }}"><i class="bi bi-receipt me-1"></i>Transactions</a><a class="btn payment-primary" href="{{ route('admin.payment-gateways.index') }}"><i class="bi bi-gear me-1"></i>Manage providers</a></div></header>
    <div class="payment-summary-grid">
        <article class="payment-summary-card"><span class="payment-summary-icon"><i class="bi bi-inbox"></i></span><div><span>Events received</span><strong>{{ number_format($statistics['total']) }}</strong></div></article>
        <article class="payment-summary-card"><span class="payment-summary-icon"><i class="bi bi-check-circle"></i></span><div><span>Processed</span><strong>{{ number_format($statistics['processed']) }}</strong></div></article>
        <article class="payment-summary-card"><span class="payment-summary-icon"><i class="bi bi-shield-x"></i></span><div><span>Rejected signatures</span><strong>{{ number_format($statistics['rejected']) }}</strong></div></article>
        <article class="payment-summary-card"><span class="payment-summary-icon"><i class="bi bi-exclamation-circle"></i></span><div><span>Processing errors</span><strong>{{ number_format($statistics['failed']) }}</strong></div></article>
    </div>
    <form class="admin-filter-bar payment-filter-panel" method="get" action="{{ route('admin.payment-webhooks.index') }}"><input name="gateway" value="{{ request('gateway') }}" placeholder="Gateway slug"><select name="status"><option value="">All processing states</option>@foreach (['received','verified','processed','rejected','failed'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ str($status)->headline() }}</option>@endforeach</select><button class="btn payment-primary"><i class="bi bi-funnel me-1"></i>Filter logs</button></form>
    <section class="payment-panel"><div class="payment-panel-header"><strong>Incoming events</strong><span>{{ $logs->total() }} results</span></div><div class="payment-table-scroll"><table class="payment-table"><thead><tr><th>Provider</th><th>Event</th><th>Event ID</th><th>Signature</th><th>Processing</th><th>Received</th><th>Error details</th></tr></thead><tbody>
        @forelse ($logs as $log)
            @php($statusClass = $log->processing_status === 'processed' ? 'is-success' : (in_array($log->processing_status, ['received','verified'], true) ? 'is-warning' : ($log->processing_status === 'rejected' || $log->processing_status === 'failed' ? 'is-danger' : 'is-muted')))
            <tr><td class="payment-primary-cell">{{ $log->paymentGateway?->name ?? 'Provider removed' }}<small class="payment-secondary">{{ $log->paymentGateway?->slug ?? 'Unknown' }}</small></td><td>{{ $log->event_type }}</td><td class="payment-cell-number">{{ $log->external_event_id }}</td><td><span class="payment-status {{ $log->signature_valid ? 'is-success' : 'is-danger' }}">{{ $log->signature_valid ? 'Valid' : 'Invalid' }}</span></td><td><span class="payment-status {{ $statusClass }}">{{ str($log->processing_status)->headline() }}</span></td><td>{{ $log->created_at->format('d M Y') }}<small class="payment-secondary">{{ $log->created_at->format('H:i:s') }}</small></td><td>{{ $log->processing_error ? \Illuminate\Support\Str::limit($log->processing_error, 120) : 'â€”' }}</td></tr>
        @empty
            <tr><td colspan="7"><div class="payment-empty"><span class="payment-empty-icon"><i class="bi bi-shield-check"></i></span><strong>No webhook events received</strong><p>Provider callbacks will appear here after you configure a webhook endpoint.</p></div></td></tr>
        @endforelse
    </tbody></table></div>@if($logs->hasPages())<div class="payment-pagination">{{ $logs->links() }}</div>@endif</section>
</div>
@endsection
