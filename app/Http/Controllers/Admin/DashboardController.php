<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\CarbonInterface;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $tables = [
            'buses' => 'buses',
            'agents' => 'agents',
            'drivers' => 'drivers',
            'conductors' => 'conductors',
        ];

        $statistics = [];

        foreach ($tables as $key => $table) {
            $available = Schema::hasTable($table);

            $statistics[$key] = [
                'value' => $available ? DB::table($table)->count() : 0,
                'available' => $available,
            ];
        }

        $tourColumns = Schema::hasTable('tours') ? Schema::getColumnListing('tours') : [];
        $activeTours = 0;

        if (\in_array('status', $tourColumns, true)) {
            $activeTours = DB::table('tours')->whereRaw('LOWER(status) = ?', ['active'])->count();
        } elseif (\in_array('is_active', $tourColumns, true)) {
            $activeTours = DB::table('tours')->where('is_active', true)->count();
        }

        $statistics['tours'] = [
            'value' => $activeTours,
            'available' => $tourColumns !== [],
        ];

        $bookingTable = Schema::hasTable('bookings') ? 'bookings' : (Schema::hasTable('booking_records') ? 'booking_records' : 'bookings');
        $bookingColumns = Schema::hasTable($bookingTable) ? Schema::getColumnListing($bookingTable) : [];
        $bookingStatusColumn = $this->firstExistingColumn($bookingColumns, ['status', 'booking_status']);
        $bookingAvailable = $bookingColumns !== [];
        $bookingStatusAvailable = $bookingStatusColumn !== null;
        $todayBookings = 0;

        if (\in_array('created_at', $bookingColumns, true)) {
            $todayBookings = DB::table($bookingTable)
                ->whereDate('created_at', now()->toDateString())
                ->count();
        }

        $bookingCounts = [
            'today' => $todayBookings,
            'pending' => $this->countBookingsWithStatus($bookingTable, $bookingStatusColumn, ['pending', 'awaiting_payment']),
            'confirmed' => $this->countBookingsWithStatus($bookingTable, $bookingStatusColumn, ['confirmed']),
            'cancelled' => $this->countBookingsWithStatus($bookingTable, $bookingStatusColumn, ['cancelled', 'canceled']),
        ];

        $statistics['bookings'] = [
            'value' => $bookingAvailable ? DB::table($bookingTable)->count() : 0,
            'available' => $bookingAvailable,
        ];

        $paymentColumns = Schema::hasTable('payments') ? Schema::getColumnListing('payments') : (Schema::hasTable('booking_payments') ? Schema::getColumnListing('booking_payments') : []);
        $paymentTable = Schema::hasTable('payments') ? 'payments' : 'booking_payments';
        $amountColumn = $this->firstExistingColumn($paymentColumns, ['amount', 'total_amount']);
        $paymentDateColumn = $this->firstExistingColumn($paymentColumns, ['paid_at', 'created_at']);
        $paymentAvailable = \in_array('status', $paymentColumns, true) && $amountColumn !== null;
        $revenue = [
            'today' => [
                'value' => $this->sumSuccessfulPayments($paymentAvailable, $paymentTable, $amountColumn, $paymentDateColumn, now()->startOfDay()),
                'available' => $paymentAvailable && $paymentDateColumn !== null,
            ],
            'month' => [
                'value' => $this->sumSuccessfulPayments($paymentAvailable, $paymentTable, $amountColumn, $paymentDateColumn, now()->startOfMonth()),
                'available' => $paymentAvailable && $paymentDateColumn !== null,
            ],
            'total' => [
                'value' => $this->sumSuccessfulPayments($paymentAvailable, $paymentTable, $amountColumn, null, null),
                'available' => $paymentAvailable,
            ],
        ];

        return response()->view('admin.dashboard.index', [
            'statistics' => $statistics,
            'bookingCounts' => $bookingCounts,
            'bookingAvailable' => $bookingAvailable,
            'bookingStatusAvailable' => $bookingStatusAvailable,
            'bookingTodayAvailable' => \in_array('created_at', $bookingColumns, true),
            'revenue' => $revenue,
            'recentBookings' => $this->recentBookings($bookingTable, $bookingColumns),
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    /**
     * @param  list<string>  $statuses
     */
    private function countBookingsWithStatus(string $table, ?string $statusColumn, array $statuses): int
    {
        if ($statusColumn === null) {
            return 0;
        }

        return DB::table($table)->whereIn(DB::raw('LOWER('.$statusColumn.')'), $statuses)->count();
    }

    /**
     * @param  list<string>  $columns
     * @param  list<string>  $candidates
     */
    private function firstExistingColumn(array $columns, array $candidates): ?string
    {
        foreach ($candidates as $candidate) {
            if (\in_array($candidate, $columns, true)) {
                return $candidate;
            }
        }

        return null;
    }

    private function sumSuccessfulPayments(
        bool $available,
        string $table,
        ?string $amountColumn,
        ?string $dateColumn,
        ?CarbonInterface $since,
    ): float {
        if (! $available || $amountColumn === null || ($since !== null && $dateColumn === null)) {
            return 0.0;
        }

        $query = DB::table($table)
            ->whereIn(DB::raw('LOWER(status)'), ['successful', 'success', 'succeeded', 'paid', 'completed']);

        if ($since !== null && $dateColumn !== null) {
            $query->where($dateColumn, '>=', $since);
        }

        return (float) ($query->sum($amountColumn) ?? 0);
    }

    /**
     * @param  list<string>  $columns
     * @return list<array{id: string, customer: string, journey: string, travel_date: string, amount: string, status: string, status_class: string}>
     */
    private function recentBookings(string $table, array $columns): array
    {
        if ($columns === []) {
            return [];
        }

        $fields = [
            'id' => $this->firstExistingColumn($columns, ['booking_reference', 'id']),
            'customer' => $this->firstExistingColumn($columns, ['customer_name', 'passenger_name']),
            'journey' => $this->firstExistingColumn($columns, ['journey', 'route_name']),
            'travel_date' => $this->firstExistingColumn($columns, ['travel_date', 'booking_date']),
            'amount' => $this->firstExistingColumn($columns, ['amount', 'total_amount']),
            'status' => $this->firstExistingColumn($columns, ['status', 'booking_status']),
        ];
        $selectedColumns = array_values(array_filter($fields));

        if ($selectedColumns === []) {
            return [];
        }

        if ($fields['status'] !== null && $fields['status'] !== 'status') {
            $query = DB::table($table)->select($selectedColumns)->addSelect($fields['status'].' as status');
        } else {
            $query = DB::table($table)->select($selectedColumns);
        }

        if (\in_array('id', $columns, true)) {
            $query->orderByDesc('id');
        } elseif (\in_array('created_at', $columns, true)) {
            $query->orderByDesc('created_at');
        }

        return $query->limit(5)->get()->map(function (object $booking) use ($fields): array {
            $value = static fn (?string $field): string => $field !== null && isset($booking->{$field})
                ? (string) $booking->{$field}
                : '-';
            $status = $fields['status'] !== null && isset($booking->status) ? (string) $booking->status : $value($fields['status']);
            $statusKey = strtolower($status);
            $statusClass = match ($statusKey) {
                'confirmed', 'successful', 'paid' => 'success',
                'pending' => 'warning',
                'cancelled', 'canceled' => 'danger',
                default => 'secondary',
            };
            $travelDate = $value($fields['travel_date']);

            return [
                'id' => $value($fields['id']),
                'customer' => $value($fields['customer']),
                'journey' => $value($fields['journey']),
                'travel_date' => $travelDate === '-' ? $travelDate : date('M d, Y', strtotime($travelDate)),
                'amount' => $fields['amount'] !== null && isset($booking->{$fields['amount']})
                    ? number_format((float) $booking->{$fields['amount']}, 2)
                    : '-',
                'status' => $status,
                'status_class' => $statusClass,
            ];
        })->all();
    }
}
