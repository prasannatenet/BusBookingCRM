@extends('admin.layouts.app')

@section('title', $gateway ? 'Edit Payment Provider' : 'Add Payment Provider')
@section('page-title', 'Payment Providers')

@section('content')
    @php($selectedDriver = old('driver', $gateway?->driver ?? 'razorpay'))
    <div class="payment-page provider-form-page">
        <div class="provider-form-heading">
            <h2>{{ $gateway ? 'Edit Payment Provider' : 'Add Payment Provider' }}</h2>
            <a class="provider-form-cancel" href="{{ route('admin.payment-gateways.index') }}"><i class="bi bi-arrow-left"></i> Cancel</a>
        </div>
        <form method="post" action="{{ $gateway ? route('admin.payment-gateways.update', $gateway) : route('admin.payment-gateways.store') }}">
            @csrf
            @if ($gateway) @method('PUT') @endif
            <section class="provider-form-card">
                <header><i class="bi bi-credit-card"></i><strong>Provider Details</strong></header>
                <div class="provider-form-fields">
                    @if (!$gateway)
                    <label class="provider-field"><span>Name <b>*</b></span><input name="name" value="{{ old('name', '') }}" placeholder="e.g. Stripe, Razorpay" maxlength="100" required>@error('name')<small class="text-danger">{{ $message }}</small>@enderror</label>
                    <label class="provider-field"><span>Slug <b>*</b></span><input id="providerSlug" name="slug" value="{{ old('slug', '') }}" placeholder="e.g. stripe, razorpay" maxlength="100" pattern="[A-Za-z0-9_-]+" required><small>Used internally to select provider.</small>@error('slug')<small class="text-danger">{{ $message }}</small>@enderror</label>
                    @endif
                    <label class="provider-field"><span>Provider <b>*</b></span><select id="providerChoice" name="driver" required @disabled($gateway)>@foreach ($catalog as $key => $item)<option value="{{ $key }}" @selected($selectedDriver === $key)>{{ $item['name'] }}{{ $item['implemented'] ? '' : ' (unavailable)' }}</option>@endforeach</select></label>
                    @if ($gateway)<input type="hidden" name="driver" value="{{ $gateway->driver }}">@endif
                    <label class="provider-field"><span>Environment <b>*</b></span><select name="environment" required><option value="test" @selected(old('environment', $gateway?->environment ?? 'test') === 'test')>Test</option><option value="live" @selected(old('environment', $gateway?->environment ?? 'test') === 'live')>Live</option></select>@error('environment')<small class="text-danger">{{ $message }}</small>@enderror</label>
                    <label class="provider-active-field"><input type="checkbox" name="activate" value="1" @checked(old('activate', $gateway?->is_active ?? false))><span>Active</span></label>
                    <div id="providerCredentials" class="provider-form-fields"></div>
                </div>
                <p class="provider-form-note">Credentials are encrypted when saved. Leave saved fields blank to keep their current values.</p>
                <div class="provider-form-actions"><button type="submit" class="provider-create-button"><i class="bi bi-check2-circle"></i> {{ $gateway ? 'Save Provider' : 'Create Provider' }}</button><a class="provider-form-cancel" href="{{ route('admin.payment-gateways.index') }}"><i class="bi bi-arrow-left"></i> Cancel</a></div>
            </section>
        </form>
    </div>
@endsection

@push('scripts')
<script>
const providerChoice = document.getElementById('providerChoice');
const providerSlug = document.getElementById('providerSlug');
const credentialContainer = document.getElementById('providerCredentials');
const gatewayCatalog = @json($catalog);
const credentialLabels = @json($driverFieldLabels);
const savedCredentials = @json($gateway ? array_fill_keys(array_keys($gateway->credentials ?? []), true) : []);
function renderProviderCredentials() {
    const driver = providerChoice.value;
    credentialContainer.replaceChildren();
    (gatewayCatalog[driver]?.fields || []).forEach((field) => {
        const label = document.createElement('label');
        label.className = 'provider-field';
        const title = document.createElement('span');
        title.textContent = credentialLabels[driver]?.[field] || field.replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase());
        const input = document.createElement('input');
        input.name = `credentials[${field}]`;
        input.type = 'password';
        input.autocomplete = 'new-password';
        input.placeholder = savedCredentials[field] ? 'Saved - enter to replace' : `Enter ${title.textContent}`;
        label.append(title, input);
        credentialContainer.append(label);
    });
}
if (providerChoice) {
    providerChoice.addEventListener('change', () => {
        renderProviderCredentials();
        if (providerSlug && !providerSlug.dataset.manuallyEdited) providerSlug.value = providerChoice.value;
    });
    renderProviderCredentials();
}
if (providerSlug) {
    providerSlug.addEventListener('input', () => { providerSlug.dataset.manuallyEdited = '1'; });
}
</script>
@endpush
