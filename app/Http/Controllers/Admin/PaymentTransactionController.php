<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookingPayment;
use App\Models\PaymentGateway;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentTransactionController extends Controller
{
    public function index(Request $request): View
    {
        $query = BookingPayment::query()->with(['booking', 'paymentGateway'])->when($request->filled('gateway'), fn ($query) => $query->where('gateway', $request->string('gateway')->toString()))->when($request->filled('status'), fn ($query) => $query->where('payment_status', $request->string('status')->toString()))->when($request->filled('currency'), fn ($query) => $query->where('currency', $request->string('currency')->toString()))->when($request->filled('search'), fn ($query) => $query->where(fn ($subquery) => $subquery->where('payment_reference', 'like', '%'.$request->search.'%')->orWhere('transaction_id', 'like', '%'.$request->search.'%')->orWhereHas('booking', fn ($booking) => $booking->where('booking_reference', 'like', '%'.$request->search.'%'))))->latest();

        $payments = $query->paginate(25)->withQueryString();

        return view('admin.payment-gateways.transactions', [
            'payments' => $payments,
            'gateways' => PaymentGateway::query()->orderBy('name')->get(['slug', 'name']),
            'statistics' => [
                'total' => BookingPayment::query()->count(),
                'paid' => BookingPayment::query()->where('payment_status', 'paid')->count(),
                'pending' => BookingPayment::query()->whereIn('payment_status', ['pending', 'processing'])->count(),
                'failed' => BookingPayment::query()->whereIn('payment_status', ['failed', 'review_required'])->count(),
            ],
        ]);
    }
}
