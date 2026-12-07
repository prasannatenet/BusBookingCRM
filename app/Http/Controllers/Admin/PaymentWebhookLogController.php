<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentWebhookLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentWebhookLogController extends Controller
{
    public function index(Request $request): View
    {
        $logs = PaymentWebhookLog::query()->with('paymentGateway')->when($request->filled('status'), fn ($query) => $query->where('processing_status', $request->string('status')->toString()))->when($request->filled('gateway'), fn ($query) => $query->whereHas('paymentGateway', fn ($gateway) => $gateway->where('slug', $request->string('gateway')->toString())))->latest()->paginate(30)->withQueryString();

        return view('admin.payment-gateways.webhooks', [
            'logs' => $logs,
            'statistics' => [
                'total' => PaymentWebhookLog::query()->count(),
                'processed' => PaymentWebhookLog::query()->where('processing_status', 'processed')->count(),
                'rejected' => PaymentWebhookLog::query()->where('processing_status', 'rejected')->count(),
                'failed' => PaymentWebhookLog::query()->where('processing_status', 'failed')->count(),
            ],
        ]);
    }
}
