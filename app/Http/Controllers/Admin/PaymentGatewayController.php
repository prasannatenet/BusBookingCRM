<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentGateway;
use App\Models\PaymentWebhookLog;
use App\Payments\Managers\PaymentGatewayManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentGatewayController extends Controller
{
    public function __construct(private readonly PaymentGatewayManager $manager) {}

    public function index(): View
    {
        $gateways = PaymentGateway::query()->withCount('payments')->orderBy('display_order')->orderBy('name')->get();

        return view('admin.payment-gateways.index', [
            'gateways' => $gateways,
            'catalog' => $this->manager->catalog(),
            'statistics' => [
                'total' => $gateways->count(),
                'active' => $gateways->where('is_active', true)->count(),
                'test' => $gateways->where('environment', 'test')->count(),
                'transactions' => $gateways->sum('payments_count'),
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.payment-gateways.form', ['gateway' => null, 'catalog' => $this->manager->catalog(), 'driverFieldLabels' => $this->driverFieldLabels()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $gateway = $this->save($request);

        return redirect()->route('admin.payment-gateways.edit', $gateway)->with('success', 'Gateway configuration saved. Test the connection before activating it.');
    }

    public function edit(PaymentGateway $payment_gateway): View
    {
        return view('admin.payment-gateways.form', ['gateway' => $payment_gateway, 'catalog' => $this->manager->catalog(), 'driverFieldLabels' => $this->driverFieldLabels()]);
    }

    public function update(Request $request, PaymentGateway $payment_gateway): RedirectResponse
    {
        $this->save($request, $payment_gateway);

        return back()->with('success', 'Gateway configuration updated.');
    }

    public function destroy(PaymentGateway $payment_gateway): RedirectResponse
    {
        PaymentWebhookLog::query()->where('payment_gateway_id', $payment_gateway->id)->update(['payment_gateway_id' => null]);
        $payment_gateway->delete();

        return redirect()->route('admin.payment-gateways.index')->with('success', 'Payment provider deleted. Existing transaction history has been retained.');
    }

    public function toggle(PaymentGateway $payment_gateway): RedirectResponse
    {
        abort_unless($this->manager->implemented($payment_gateway->driver), 422, 'This provider has no payment driver yet.');
        $payment_gateway->update(['is_active' => ! $payment_gateway->is_active]);
        if (! $payment_gateway->is_active && $payment_gateway->is_default) {
            $payment_gateway->update(['is_default' => false]);
        }

        return back()->with('success', 'Gateway status updated.');
    }

    public function makeDefault(PaymentGateway $payment_gateway): RedirectResponse
    {
        abort_unless($payment_gateway->is_active, 422, 'Activate this gateway before making it the default.');
        PaymentGateway::query()->where('is_default', true)->update(['is_default' => false]);
        $payment_gateway->update(['is_default' => true]);

        return back()->with('success', 'Preferred gateway updated.');
    }

    public function test(PaymentGateway $payment_gateway): RedirectResponse
    {
        abort_unless($this->manager->implemented($payment_gateway->driver), 422, 'This provider has no connection test yet.');
        $result = $this->manager->driver($payment_gateway)->testConnection($payment_gateway);
        $payment_gateway->update(['last_tested_at' => now(), 'test_result' => $result['success'] ? 'success' : 'failed']);

        return back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    private function save(Request $request, ?PaymentGateway $gateway = null): PaymentGateway
    {
        $catalog = $this->manager->catalog();
        $driver = $request->input('driver', $gateway?->driver);
        abort_unless(is_string($driver) && isset($catalog[$driver]), 422, 'Select a supported gateway provider.');
        $provider = $catalog[$driver];
        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'slug' => [$gateway ? 'sometimes' : 'required', 'alpha_dash:ascii', 'max:100', Rule::unique('payment_gateways', 'slug')->ignore($gateway?->id)],
            'environment' => ['required', 'in:test,live'],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
        foreach ($provider['fields'] as $field) {
            $rules['credentials.'.$field] = ['nullable', 'string', 'max:500'];
        }
        $data = $request->validate($rules);
        $credentials = $gateway?->credentials ?? [];
        foreach ($provider['fields'] as $field) {
            $value = trim((string) data_get($data, 'credentials.'.$field, ''));
            if ($value !== '') {
                $credentials[$field] = $value;
            }
        }
        if ($provider['implemented'] && $request->boolean('activate')) {
            foreach ($provider['required_fields'] as $required) {
                if (empty($credentials[$required])) {
                    abort(422, 'Complete the required credentials before activating this provider.');
                }
            }
        }
        abort_if(! $provider['implemented'] && $request->boolean('activate'), 422, 'This provider cannot be activated until its secure driver has been implemented.');
        $gateway ??= new PaymentGateway;
        $gateway->fill([
            'name' => $data['name'],
            'slug' => $data['slug'] ?? $gateway->slug,
            'driver' => $driver,
            'environment' => $data['environment'],
            'credentials' => $credentials,
            'configuration' => [],
            'supported_currencies' => ['INR'],
            'supported_payment_methods' => ['card', 'wallet', 'upi', 'netbanking'],
            'is_active' => $request->boolean('activate') && $provider['implemented'],
            'display_order' => $data['display_order'] ?? 0,
        ]);
        $gateway->save();

        return $gateway;
    }

    private function driverFieldLabels(): array
    {
        return [
            'razorpay' => ['key_id' => 'Key ID', 'key_secret' => 'Key Secret', 'webhook_secret' => 'Webhook Secret'],
            'stripe' => ['publishable_key' => 'Publishable Key', 'secret_key' => 'Secret Key', 'webhook_secret' => 'Webhook Signing Secret'],
            'payu' => ['merchant_key' => 'Merchant Key', 'merchant_salt' => 'Merchant Salt', 'webhook_secret' => 'Callback Secret'],
            'cashfree' => ['app_id' => 'App ID', 'secret_key' => 'Secret Key', 'api_version' => 'API Version', 'webhook_secret' => 'Webhook Secret'],
            'phonepe' => ['client_id' => 'Client ID', 'client_secret' => 'Client Secret', 'client_version' => 'Client Version', 'merchant_id' => 'Merchant ID', 'webhook_secret' => 'Webhook Secret'],
            'paypal' => ['client_id' => 'Client ID', 'client_secret' => 'Client Secret', 'webhook_id' => 'Webhook ID'],
        ];
    }
}
