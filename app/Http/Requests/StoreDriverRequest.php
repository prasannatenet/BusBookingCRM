<?php

namespace App\Http\Requests;

use App\Models\Driver;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreDriverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->slug === 'admin'
            && $this->user()?->role?->is_active === true;
    }

    public function rules(): array
    {
        $driver = $this->route('driver');
        $record = $driver instanceof Driver ? $driver : null;
        $createAccount = $this->boolean('create_login');

        return [
            'full_name' => ['required', 'string', 'max:160'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', Rule::in(['male', 'female', 'other'])],
            'mobile_number' => ['required', 'string', 'max:30'],
            'alternate_mobile' => ['nullable', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255', Rule::unique('drivers', 'email')->ignore($record), Rule::unique('users', 'email')->ignore($record?->user_id)],
            'address' => ['nullable', 'string', 'max:2000'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:20'],
            'license_number' => ['required', 'string', 'max:100', Rule::unique('drivers', 'license_number')->ignore($record)],
            'license_type' => ['nullable', 'string', 'max:100'],
            'license_issue_date' => ['nullable', 'date', 'before_or_equal:today'],
            'license_expiry_date' => ['nullable', 'date', 'after:license_issue_date'],
            'license_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'license_verification_status' => ['required', Rule::in(['pending', 'verified', 'rejected', 'expired'])],
            'emergency_contact_name' => ['nullable', 'string', 'max:160'],
            'emergency_contact_number' => ['nullable', 'string', 'max:30'],
            'joining_date' => ['nullable', 'date'],
            'experience_years' => ['required', 'integer', 'between:0,70'],
            'status' => ['required', Rule::in(['active', 'inactive', 'on_leave', 'suspended'])],
            'notes' => ['nullable', 'string', 'max:5000'],
            'create_login' => ['nullable', 'boolean'],
            'password' => [$createAccount && $record?->user_id === null ? 'required' : 'nullable', 'string', 'min:12', 'confirmed'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('email')) {
            $this->merge(['email' => Str::lower(trim((string) $this->input('email')))]);
        }
    }
}
