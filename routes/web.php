<?php

use App\Http\Controllers\Admin\AgentController;
use App\Http\Controllers\Admin\AmenityCategoryController;
use App\Http\Controllers\Admin\AmenityController;
use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\BusController;
use App\Http\Controllers\Admin\CompanyProfileController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DriverController as AdminDriverController;
use App\Http\Controllers\Admin\EmailManagementController;
use App\Http\Controllers\Admin\PaymentGatewayController;
use App\Http\Controllers\Admin\PaymentTransactionController;
use App\Http\Controllers\Admin\PaymentWebhookLogController;
use App\Http\Controllers\Admin\SeatLayoutController;
use App\Http\Controllers\Admin\TourController;
use App\Http\Controllers\Agent\Auth\LoginController as AgentLoginController;
use App\Http\Controllers\Agent\DashboardController as AgentDashboardController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\Driver\Auth\LoginController as DriverLoginController;
use App\Http\Controllers\Driver\DashboardController as DriverDashboardController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PublicTourController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicTourController::class, 'index'])->name('home');
Route::get('/tours', [PublicTourController::class, 'index'])->name('tours.index');
Route::get('/tours/{tour}', [PublicTourController::class, 'show'])->name('tours.show');
Route::get('/tours/{tour}/seats', [BookingController::class, 'seats'])->name('bookings.seats');
Route::post('/tours/{tour}/seats', [BookingController::class, 'lock'])->middleware('throttle:20,1')->name('bookings.lock');
Route::get('/tours/{tour}/checkout', [BookingController::class, 'checkout'])->name('bookings.checkout');
Route::post('/tours/{tour}/checkout', [BookingController::class, 'store'])->middleware('throttle:10,1')->name('bookings.store');
Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
Route::get('/bookings/{booking}/ticket', [BookingController::class, 'ticket'])->name('bookings.ticket');
Route::post('/bookings/{booking}/confirm', [BookingController::class, 'confirm'])->middleware('throttle:10,1')->name('bookings.confirm');
Route::get('/bookings/{booking}/payment', [PaymentController::class, 'checkout'])->name('payments.checkout');
Route::post('/bookings/{booking}/payment', [PaymentController::class, 'initiate'])->middleware('throttle:10,1')->name('payments.initiate');
Route::post('/bookings/{booking}/payment/verify', [PaymentController::class, 'verify'])->middleware('throttle:10,1')->name('payments.verify');
Route::match(['GET', 'POST'], '/bookings/{booking}/payment/return', [PaymentController::class, 'returnFromProvider'])->middleware('throttle:20,1')->name('payments.return');
Route::post('/webhooks/payments/{gateway}', [PaymentController::class, 'webhook'])->middleware('throttle:120,1')->name('payments.webhook');
Route::middleware('auth')->post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
Route::get('/my-bookings', [BookingController::class, 'mine'])->middleware('auth')->name('bookings.mine');

Route::prefix('driver')->name('driver.')->group(function (): void {
    Route::get('/login', [DriverLoginController::class, 'create'])->name('login');
    Route::post('/login', [DriverLoginController::class, 'store'])->middleware('throttle:10,1')->name('login.submit');
    Route::middleware(['auth', 'driver'])->group(function (): void {
        Route::post('/logout', [DriverLoginController::class, 'destroy'])->name('logout');
        Route::get('/dashboard', [DriverDashboardController::class, 'index'])->name('dashboard');
        Route::get('/tours', [DriverDashboardController::class, 'tours'])->name('tours.index');
        Route::get('/tours/{tour}', [DriverDashboardController::class, 'show'])->name('tours.show');
        Route::post('/tours/{tour}/status', [DriverDashboardController::class, 'updateStatus'])->name('tours.status');
        Route::get('/profile', [DriverDashboardController::class, 'profile'])->name('profile');
        Route::put('/profile', [DriverDashboardController::class, 'updateProfile'])->name('profile.update');
    });
});

Route::prefix('agent')->name('agent.')->group(function (): void {
    Route::get('/login', [AgentLoginController::class, 'create'])->name('login');
    Route::post('/login', [AgentLoginController::class, 'store'])->middleware('throttle:10,1')->name('login.submit');
    Route::middleware(['auth', 'role:agent'])->group(function (): void {
        Route::post('/logout', [AgentLoginController::class, 'destroy'])->name('logout');
        Route::get('/dashboard', [AgentDashboardController::class, 'index'])->name('dashboard');
        Route::get('/bookings', [AgentDashboardController::class, 'bookings'])->name('bookings.index');
        Route::get('/bookings/create', [AgentDashboardController::class, 'createBooking'])->name('bookings.create');
        Route::post('/bookings', [AgentDashboardController::class, 'storeBooking'])->middleware('throttle:10,1')->name('bookings.store');
        Route::get('/tours', [AgentDashboardController::class, 'tours'])->name('tours.index');
        Route::get('/commissions', [AgentDashboardController::class, 'commissions'])->name('commissions.index');
        Route::get('/cities', [AgentDashboardController::class, 'cities'])->name('cities.index');
    });
});

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.submit');
    Route::post('/logout', [LoginController::class, 'destroy'])
        ->middleware('auth')
        ->name('logout');

    Route::get('/dashboard', DashboardController::class)
        ->middleware(['auth', 'role:admin'])
        ->name('dashboard');

    Route::middleware(['auth', 'role:admin'])->group(function (): void {
        Route::get('/agents', [AgentController::class, 'index'])->name('agents.index');
        Route::get('/agents/cities', [AgentController::class, 'cities'])->name('agents.cities');
        Route::post('/agents/cities', [AgentController::class, 'storeCity'])->name('agents.cities.store');
        Route::get('/agents/create', [AgentController::class, 'create'])->name('agents.create');
        Route::post('/agents', [AgentController::class, 'store'])->name('agents.store');
        Route::get('/agents/{agent}/edit', [AgentController::class, 'edit'])->name('agents.edit');
        Route::put('/agents/{agent}', [AgentController::class, 'update'])->name('agents.update');
        Route::get('/agents/{agent}/bookings', [AgentController::class, 'bookings'])->name('agents.bookings');
        Route::get('/company-profile', [CompanyProfileController::class, 'edit'])->name('company-profile.edit');
        Route::put('/company-profile', [CompanyProfileController::class, 'update'])->name('company-profile.update');
        Route::get('/email-management', [EmailManagementController::class, 'dashboard'])->name('email-management.index');
        Route::get('/email-management/smtp', [EmailManagementController::class, 'smtp'])->name('email-management.smtp');
        Route::put('/email-management/smtp', [EmailManagementController::class, 'saveSmtp'])->name('email-management.smtp.update');
        Route::post('/email-management/smtp/test-connection', [EmailManagementController::class, 'testConnection'])->middleware('throttle:5,10')->name('email-management.smtp.test-connection');
        Route::post('/email-management/smtp/test-email', [EmailManagementController::class, 'sendTestEmail'])->middleware('throttle:5,10')->name('email-management.smtp.test-email');
        Route::post('/email-management/smtp/disable', [EmailManagementController::class, 'disableSmtp'])->name('email-management.smtp.disable');
        Route::get('/email-management/settings', [EmailManagementController::class, 'settings'])->name('email-management.settings');
        Route::put('/email-management/settings', [EmailManagementController::class, 'updateSettings'])->name('email-management.settings.update');
        Route::get('/email-templates', [EmailManagementController::class, 'templates'])->name('email-templates.index');
        Route::get('/email-templates/create', [EmailManagementController::class, 'createTemplate'])->name('email-templates.create');
        Route::post('/email-templates', [EmailManagementController::class, 'storeTemplate'])->name('email-templates.store');
        Route::get('/email-templates/{email_template}/edit', [EmailManagementController::class, 'editTemplate'])->name('email-templates.edit');
        Route::put('/email-templates/{email_template}', [EmailManagementController::class, 'updateTemplate'])->name('email-templates.update');
        Route::get('/email-templates/{email_template}/preview', [EmailManagementController::class, 'previewTemplate'])->name('email-templates.preview');
        Route::post('/email-templates/{email_template}/toggle', [EmailManagementController::class, 'toggleTemplate'])->name('email-templates.toggle');
        Route::post('/email-templates/{email_template}/test', [EmailManagementController::class, 'sendTemplateTest'])->middleware('throttle:5,10')->name('email-templates.test');
        Route::get('/email-logs', [EmailManagementController::class, 'logs'])->name('email-logs.index');
        Route::get('/email-logs/{emailLog}', [EmailManagementController::class, 'showLog'])->name('email-logs.show');
        Route::post('/email-logs/{emailLog}/retry', [EmailManagementController::class, 'retryLog'])->name('email-logs.retry');
        Route::resource('payment-gateways', PaymentGatewayController::class)->except(['show', 'destroy']);
        Route::post('/payment-gateways/{payment_gateway}/toggle', [PaymentGatewayController::class, 'toggle'])->name('payment-gateways.toggle');
        Route::post('/payment-gateways/{payment_gateway}/default', [PaymentGatewayController::class, 'makeDefault'])->name('payment-gateways.default');
        Route::post('/payment-gateways/{payment_gateway}/test', [PaymentGatewayController::class, 'test'])->name('payment-gateways.test');
        Route::get('/payment-transactions', [PaymentTransactionController::class, 'index'])->name('payment-transactions.index');
        Route::get('/payment-webhooks', [PaymentWebhookLogController::class, 'index'])->name('payment-webhooks.index');
        Route::resource('bookings', AdminBookingController::class)->only(['index', 'show', 'create', 'store']);
        Route::post('/bookings/{booking}/action', [AdminBookingController::class, 'action'])->name('bookings.action');
        Route::resource('amenities', AmenityController::class);
        Route::patch('/amenities/{amenity}/status', [AmenityController::class, 'updateStatus'])->name('amenities.status');
        Route::resource('amenity-categories', AmenityCategoryController::class)->except(['show']);
        Route::patch('/amenity-categories/{amenity_category}/status', [AmenityCategoryController::class, 'updateStatus'])
            ->name('amenity-categories.status');

        Route::get('/buses/create', [BusController::class, 'create'])->name('buses.create');
        Route::resource('buses', BusController::class)->except(['create']);

        Route::get('/drivers/assignments', [AdminDriverController::class, 'assignments'])->name('drivers.assignments');
        Route::get('/drivers/availability', [AdminDriverController::class, 'availability'])->name('drivers.availability');
        Route::post('/drivers/{driver}/availability', [AdminDriverController::class, 'availabilityUpdate'])->name('drivers.availability.store');
        Route::get('/drivers/reports', [AdminDriverController::class, 'reports'])->name('drivers.reports');
        Route::get('/drivers/reports/export', [AdminDriverController::class, 'exportReports'])->name('drivers.reports.export');
        Route::get('/drivers/{driver}/documents', [AdminDriverController::class, 'documents'])->name('drivers.documents');
        Route::post('/drivers/{driver}/account', [AdminDriverController::class, 'account'])->name('drivers.account');
        Route::post('/drivers/{driver}/documents', [AdminDriverController::class, 'storeDocument'])->name('drivers.documents.store');
        Route::get('/driver-documents/{document}/download', [AdminDriverController::class, 'downloadDocument'])->name('driver-documents.download');
        Route::patch('/driver-documents/{document}/verification', [AdminDriverController::class, 'verifyDocument'])->name('driver-documents.verify');
        Route::resource('drivers', AdminDriverController::class);
        Route::patch('/buses/{bus}/status', [BusController::class, 'updateStatus'])->name('buses.status');
        Route::get('/seat-layouts', [SeatLayoutController::class, 'index'])->name('seat-layouts.index');
        Route::get('/buses/{bus}/seat-layouts', [SeatLayoutController::class, 'edit'])->name('buses.seat-layouts.edit');
        Route::put('/buses/{bus}/seat-layouts', [SeatLayoutController::class, 'update'])->name('buses.seat-layouts.update');
        Route::post('/buses/{bus}/seat-layouts/templates/{template}/apply', [SeatLayoutController::class, 'applyTemplate'])
            ->name('buses.seat-layouts.templates.apply');
        Route::post('/buses/{bus}/seat-layouts/{seatLayout}/duplicate', [SeatLayoutController::class, 'duplicateDeck'])
            ->scopeBindings()
            ->name('buses.seat-layouts.duplicate');
        Route::delete('/seat-layouts/templates/{template}', [SeatLayoutController::class, 'destroyTemplate'])
            ->name('seat-layouts.templates.destroy');
        Route::get('/tours/upcoming', [TourController::class, 'index'])->name('tours.upcoming');
        Route::get('/tours/today', fn () => redirect()->route('admin.tours.index', ['date_from' => now()->toDateString(), 'date_to' => now()->toDateString()]))->name('tours.today');
        Route::get('/tours/ongoing', fn () => redirect()->route('admin.tours.index', ['status' => 'in_progress']))->name('tours.ongoing');
        Route::get('/tours/completed', fn () => redirect()->route('admin.tours.index', ['status' => 'completed']))->name('tours.completed');
        Route::get('/tours/cancelled', fn () => redirect()->route('admin.tours.index', ['status' => 'cancelled']))->name('tours.cancelled');
        Route::resource('tours', TourController::class);
        Route::post('/tours/{tour}/status', [TourController::class, 'updateStatus'])->name('tours.status');
        Route::post('/tours/{tour}/duplicate', [TourController::class, 'duplicate'])->name('tours.duplicate');
        Route::get('/tours/{tour}/seats', [TourController::class, 'seats'])->name('tours.seats');
        Route::patch('/tours/{tour}/seats/{seat}', [TourController::class, 'updateSeat'])->name('tours.seats.update');
    });
});
