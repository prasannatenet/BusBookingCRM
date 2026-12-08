@extends('admin.layouts.app')
@section('title', 'Payment Providers')
@section('page-title', 'Payment Providers')
@section('content')
<div class="payment-provider-list-page">
    <div class="payment-provider-list-heading">
        <div class="payment-provider-breadcrumb"><a href="{{ route('admin.dashboard') }}">Dashboard</a><i class="bi bi-chevron-right"></i><strong>Payment Providers</strong></div>
        <a class="payment-provider-add" href="{{ route('admin.payment-gateways.create') }}"><i class="bi bi-plus-lg"></i> Add Provider</a>
    </div>
    <section class="payment-provider-list-card">
        <header><strong><i class="bi bi-credit-card-2-front"></i> All Payment Providers</strong><span>{{ $gateways->count() }} {{ \Illuminate\Support\Str::plural('provider', $gateways->count()) }}</span></header>
        <div class="payment-provider-list-scroll">
            <table class="payment-provider-list-table">
                <thead><tr><th>#</th><th>Name</th><th>Slug</th><th>Public Key</th><th>Secret Key</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse ($gateways as $gateway)
                        @php($credentials = $gateway->credentials ?? [])
                        @php($publicField = ['razorpay' => 'key_id', 'stripe' => 'publishable_key', 'payu' => 'merchant_key', 'cashfree' => 'app_id', 'phonepe' => 'client_id', 'paypal' => 'client_id'][$gateway->driver] ?? null)
                        @php($publicKey = $publicField ? ($credentials[$publicField] ?? '') : '')
                        <tr>
                            <td>{{ $gateway->id }}</td>
                            <td><strong>{{ $gateway->name }}</strong></td>
                            <td><code>{{ $gateway->slug }}</code></td>
                            <td class="payment-provider-key">{{ $publicKey !== '' ? \Illuminate\Support\Str::limit($publicKey, 20) : '—' }}</td>
                            <td class="payment-provider-key">{{ count(array_filter($credentials, fn ($value) => is_string($value) && $value !== '')) > 0 ? '••••••••' : '—' }}</td>
                            <td><span class="payment-provider-status {{ $gateway->is_active ? 'is-active' : 'is-inactive' }}">{{ $gateway->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td><div class="payment-provider-row-actions">
                                <form method="post" action="{{ route('admin.payment-gateways.toggle', $gateway) }}">@csrf<button type="submit" class="payment-provider-icon-action" aria-label="{{ $gateway->is_active ? 'Deactivate' : 'Activate' }} {{ $gateway->name }}" title="{{ $gateway->is_active ? 'Deactivate' : 'Activate' }}"><i class="bi bi-toggle-{{ $gateway->is_active ? 'on' : 'off' }}"></i></button></form>
                                <a class="payment-provider-icon-action" href="{{ route('admin.payment-gateways.edit', $gateway) }}" aria-label="Edit {{ $gateway->name }}" title="Edit"><i class="bi bi-pencil"></i></a>
                                <form method="post" action="{{ route('admin.payment-gateways.destroy', $gateway) }}" onsubmit="return confirm('Delete the {{ addslashes($gateway->name) }} payment provider? Existing transaction history will be retained.');">@csrf @method('DELETE')<button type="submit" class="payment-provider-icon-action text-danger" aria-label="Delete {{ $gateway->name }}" title="Delete"><i class="bi bi-trash"></i></button></form>
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="payment-provider-list-empty">No payment providers configured yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
