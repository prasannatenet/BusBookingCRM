<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDriverRequest;
use App\Models\Driver;
use App\Models\DriverDocument;
use App\Models\Role;
use App\Models\Tour;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DriverController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', Rule::in(['active', 'inactive', 'on_leave', 'suspended'])]]);
        $drivers = Driver::query()->with('user')
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where(fn (Builder $query) => $query->where('full_name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%')->orWhere('mobile_number', 'like', '%'.$search.'%')->orWhere('driver_code', 'like', '%'.$search.'%')))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->withCount(['documents as expiring_documents_count' => fn (Builder $query) => $query->whereNotNull('expiry_date')->whereBetween('expiry_date', [today(), today()->addDays(30)])])
            ->latest()->paginate(15)->withQueryString();

        return view('admin.drivers.index', compact('drivers', 'filters'));
    }

    public function create(): View
    {
        return view('admin.drivers.form', ['driver' => new Driver(['status' => 'active']), 'isEditing' => false]);
    }

    public function store(StoreDriverRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $photoPath = $request->file('profile_photo')?->store('drivers/photos', 'local');
        $licensePath = $request->file('license_document')?->store('drivers/documents', 'local');

        try {
            $driver = DB::transaction(function () use ($validated, $request, $photoPath, $licensePath): Driver {
                $user = null;
                if ($request->boolean('create_login')) {
                    $role = Role::query()->where('slug', 'driver')->firstOrFail();
                    $user = User::query()->create(['name' => $validated['full_name'], 'email' => $validated['email'], 'password' => Hash::make($validated['password']), 'role_id' => $role->id]);
                }

                $driver = Driver::query()->create($this->driverAttributes($validated) + [
                    'user_id' => $user?->id, 'driver_code' => $this->newDriverCode(),
                    'profile_photo' => $photoPath, 'license_document_path' => $licensePath,
                ]);

                if ($licensePath !== null) {
                    $driver->documents()->create([
                        'document_type' => 'driving_license', 'document_number' => $driver->license_number,
                        'file_path' => $licensePath, 'issue_date' => $driver->license_issue_date,
                        'expiry_date' => $driver->license_expiry_date,
                        'verification_status' => $driver->license_verification_status,
                    ]);
                }

                return $driver;
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete(array_filter([$photoPath, $licensePath]));
            throw $exception;
        }

        return redirect()->route('admin.drivers.show', $driver)->with('success', 'Driver created successfully.');
    }

    public function show(Driver $driver): View
    {
        $driver->load(['user', 'documents.verifier']);

        return view('admin.drivers.show', compact('driver'));
    }

    public function edit(Driver $driver): View
    {
        return view('admin.drivers.form', ['driver' => $driver, 'isEditing' => true]);
    }

    public function account(Request $request, Driver $driver): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['activate', 'deactivate', 'reset_password'])],
            'password' => ['required_if:action,reset_password', 'nullable', 'string', 'min:12', 'confirmed'],
        ]);

        if ($validated['action'] === 'reset_password') {
            if ($driver->user === null) {
                throw ValidationException::withMessages(['action' => 'This driver does not have a login account.']);
            }
            $driver->user->update(['password' => Hash::make($validated['password'])]);
        } else {
            if ($driver->user === null) {
                throw ValidationException::withMessages(['action' => 'This driver does not have a login account.']);
            }
            $driver->update(['status' => $validated['action'] === 'activate' ? 'active' : 'inactive']);
        }

        return back()->with('success', 'Driver account updated.');
    }

    public function update(StoreDriverRequest $request, Driver $driver): RedirectResponse
    {
        $validated = $request->validated();
        $photoPath = $request->file('profile_photo')?->store('drivers/photos', 'local');
        $licensePath = $request->file('license_document')?->store('drivers/documents', 'local');
        $oldPaths = array_filter([$photoPath !== null ? $driver->profile_photo : null, $licensePath !== null ? $driver->license_document_path : null]);

        try {
            DB::transaction(function () use ($driver, $validated, $request, $photoPath, $licensePath): void {
                $driver->update($this->driverAttributes($validated) + array_filter(['profile_photo' => $photoPath, 'license_document_path' => $licensePath], static fn ($value) => $value !== null));

                if ($driver->user !== null) {
                    $driver->user->update(['name' => $driver->full_name, 'email' => $driver->email]);
                    if ($request->filled('password')) {
                        $driver->user->update(['password' => Hash::make($validated['password'])]);
                    }
                } elseif ($request->boolean('create_login')) {
                    $role = Role::query()->where('slug', 'driver')->firstOrFail();
                    $user = User::query()->create(['name' => $driver->full_name, 'email' => $driver->email, 'password' => Hash::make($validated['password']), 'role_id' => $role->id]);
                    $driver->update(['user_id' => $user->id]);
                }

                if ($licensePath !== null) {
                    $driver->documents()->create([
                        'document_type' => 'driving_license', 'document_number' => $driver->license_number,
                        'file_path' => $licensePath, 'issue_date' => $driver->license_issue_date,
                        'expiry_date' => $driver->license_expiry_date,
                        'verification_status' => $driver->license_verification_status,
                    ]);
                }

            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete(array_filter([$photoPath, $licensePath]));
            throw $exception;
        }

        Storage::disk('local')->delete($oldPaths);

        return redirect()->route('admin.drivers.show', $driver)->with('success', 'Driver updated successfully.');
    }

    public function assignments(Request $request): View
    {
        $filters = $request->validate(['driver_id' => ['nullable', 'integer', 'exists:drivers,id'], 'date_from' => ['nullable', 'date'], 'date_to' => ['nullable', 'date']]);
        $tours = Tour::query()->with(['bus', 'primaryDriver.driver', 'secondaryDriver.driver'])
            ->where(fn (Builder $query) => $query->whereNotNull('primary_driver_id')->orWhereNotNull('secondary_driver_id'))
            ->when($filters['driver_id'] ?? null, function (Builder $query, int $id): void {
                $userId = Driver::query()->whereKey($id)->value('user_id');
                $query->where(fn (Builder $query) => $query->where('primary_driver_id', $userId)->orWhere('secondary_driver_id', $userId));
            })
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('departure_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('departure_date', '<=', $date))
            ->orderBy('departure_date')->orderBy('departure_time')->paginate(20)->withQueryString();

        return view('admin.drivers.assignments', ['tours' => $tours, 'drivers' => Driver::query()->orderBy('full_name')->get(), 'filters' => $filters]);
    }

    public function documents(Driver $driver): View
    {
        return view('admin.drivers.documents', ['driver' => $driver, 'documents' => $driver->documents()->latest()->get()]);
    }

    public function storeDocument(Request $request, Driver $driver): RedirectResponse
    {
        $validated = $request->validate(['document_type' => ['required', 'string', 'max:80'], 'document_number' => ['nullable', 'string', 'max:100'], 'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'], 'issue_date' => ['nullable', 'date'], 'expiry_date' => ['nullable', 'date', 'after_or_equal:issue_date']]);
        $path = $request->file('file')->store('drivers/documents', 'local');
        $driver->documents()->create([
            'document_type' => $validated['document_type'], 'document_number' => $validated['document_number'] ?? null,
            'file_path' => $path, 'issue_date' => $validated['issue_date'] ?? null, 'expiry_date' => $validated['expiry_date'] ?? null,
        ]);

        return back()->with('success', 'Driver document uploaded.');
    }

    public function downloadDocument(DriverDocument $document): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download($document->file_path);
    }

    public function verifyDocument(Request $request, DriverDocument $document): RedirectResponse
    {
        $validated = $request->validate(['verification_status' => ['required', Rule::in(['verified', 'rejected', 'pending'])]]);
        $document->update(['verification_status' => $validated['verification_status'], 'verified_by' => $request->user()->id, 'verified_at' => $validated['verification_status'] === 'verified' ? now() : null]);
        if ($document->document_type === 'driving_license') {
            $document->driver->update(['license_verification_status' => $validated['verification_status']]);
        }

        return back()->with('success', 'Document verification updated.');
    }

    public function availability(): View
    {
        $drivers = Driver::query()->orderBy('full_name')->get();

        return view('admin.drivers.availability', ['drivers' => $drivers, 'availabilities' => DB::table('driver_availabilities')->orderBy('start_datetime')->get()]);
    }

    public function reports(Request $request): View
    {
        $filters = $request->validate(['date_from' => ['nullable', 'date'], 'date_to' => ['nullable', 'date']]);
        $tours = Tour::query()->with(['primaryDriver.driver', 'bus'])->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('departure_date', '>=', $date))->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('departure_date', '<=', $date))->whereNotNull('primary_driver_id')->orderByDesc('departure_date')->paginate(20)->withQueryString();

        return view('admin.drivers.reports', ['drivers' => Driver::query()->get(), 'tours' => $tours, 'filters' => $filters]);
    }

    public function exportReports(Request $request): StreamedResponse
    {
        $filters = $request->validate(['date_from' => ['nullable', 'date'], 'date_to' => ['nullable', 'date']]);
        $tours = Tour::query()->with(['bus', 'primaryDriver'])->whereNotNull('primary_driver_id')
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('departure_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('departure_date', '<=', $date))
            ->orderBy('departure_date')->get();

        return response()->streamDownload(function () use ($tours): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['Tour', 'Reference', 'Driver', 'Bus', 'Departure', 'Status']);
            foreach ($tours as $tour) {
                fputcsv($stream, [$tour->tour_name, $tour->tour_code, $tour->primaryDriver?->name, $tour->bus?->registration_number, $tour->departure_date?->format('Y-m-d').' '.$tour->departure_time, $tour->driver_trip_status ?? $tour->status]);
            }
            fclose($stream);
        }, 'driver-reports.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function availabilityUpdate(Request $request, Driver $driver): RedirectResponse
    {
        $validated = $request->validate(['start_datetime' => ['required', 'date'], 'end_datetime' => ['required', 'date', 'after:start_datetime'], 'reason' => ['nullable', 'string', 'max:500']]);
        DB::table('driver_availabilities')->insert(['driver_id' => $driver->id, 'start_datetime' => $validated['start_datetime'], 'end_datetime' => $validated['end_datetime'], 'availability_status' => 'unavailable', 'reason' => $validated['reason'] ?? null, 'created_at' => now(), 'updated_at' => now()]);

        return back()->with('success', 'Driver unavailability saved.');
    }

    private function driverAttributes(array $validated): array
    {
        return array_intersect_key($validated, array_flip(['full_name', 'date_of_birth', 'gender', 'mobile_number', 'alternate_mobile', 'email', 'address', 'city', 'state', 'pincode', 'license_number', 'license_type', 'license_issue_date', 'license_expiry_date', 'license_verification_status', 'emergency_contact_name', 'emergency_contact_number', 'joining_date', 'experience_years', 'status', 'notes']));
    }

    private function newDriverCode(): string
    {
        do {
            $code = 'DR-'.Str::upper(Str::random(8));
        } while (Driver::query()->where('driver_code', $code)->exists());

        return $code;
    }
}
