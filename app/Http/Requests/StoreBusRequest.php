<?php

namespace App\Http\Requests;

use App\Models\Amenity;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Validator;

class StoreBusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->slug === 'admin'
            && $this->user()?->role?->is_active === true;
    }

    public function rules(): array
    {
        $registrationRule = Rule::unique('buses', 'registration_number');
        $bus = $this->route('bus');

        if ($bus instanceof Bus) {
            $registrationRule->ignore($bus);
        }

        return [
            'bus_name' => ['required', 'string', 'max:120'],
            'registration_number' => ['required', 'string', 'max:40', 'alpha_dash:ascii', $registrationRule],
            'operator_name' => ['required', 'string', 'max:160'],
            'bus_model' => ['nullable', 'string', 'max:120'],
            'manufacturer' => ['nullable', 'string', 'max:120'],
            'manufacturing_year' => ['nullable', 'integer', 'between:1950,'.(now()->year + 1)],
            'bus_type' => ['required', Rule::in(array_keys(config('buses.types')))],
            'categories' => ['required', 'array', 'min:1', 'max:6'],
            'categories.*' => ['required', 'string', 'distinct', Rule::in(array_keys(config('buses.categories')))],
            'description' => ['nullable', 'string', 'max:5000'],
            'main_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'gallery_images' => ['nullable', 'array', 'max:12'],
            'gallery_images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'total_seats' => ['required', 'integer', 'between:0,100'],
            'total_berths' => ['required', 'integer', 'between:0,100'],
            'total_decks' => ['required', 'integer', 'between:1,2'],
            'number_of_rows' => ['required', 'integer', 'between:1,20'],
            'number_of_columns' => ['required', 'integer', 'between:1,12'],
            'fuel_type' => ['nullable', Rule::in(array_keys(config('buses.fuel_types')))],
            'primary_driver_id' => ['nullable', 'integer', $this->driverRule()],
            'secondary_driver_id' => [
                'nullable',
                'integer',
                'different:primary_driver_id',
                $this->driverRule(),
            ],
            'conductor_id' => ['nullable', 'integer', $this->staffRule('conductor')],
            'status' => ['required', Rule::in(array_keys(config('buses.statuses')))],
            'amenity_ids' => ['nullable', 'array', 'max:30'],
            'amenity_ids.*' => ['integer', 'distinct', 'exists:amenities,id'],
            'remove_images' => ['nullable', 'array', 'max:12'],
            'remove_images.*' => ['integer'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('registration_number')) {
            $this->merge([
                'registration_number' => Str::upper(trim((string) $this->input('registration_number'))),
            ]);
        }
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (collect($validator->errors()->keys())->contains(
                    fn (string $key): bool => Str::startsWith($key, 'amenity_ids'),
                )) {
                    return;
                }

                $amenityIds = $this->input('amenity_ids', []);

                if ($amenityIds !== [] && Amenity::query()->availableForModule('bus')->whereKey($amenityIds)->count() !== count($amenityIds)) {
                    $validator->errors()->add('amenity_ids', 'Choose only active amenities available for buses.');
                }
            },
        ];
    }

    protected function staffRule(string $roleSlug): Exists
    {
        if ($roleSlug === 'driver') {
            return Rule::exists('users', 'id')->where(static function ($query): void {
                $query->whereIn('id', Driver::query()->where('status', 'active')->whereNotNull('user_id')->select('user_id'));
            });
        }

        return Rule::exists('users', 'id')->where(
            static fn ($query) => $query->whereIn(
                'role_id',
                Role::query()->where('slug', $roleSlug)->select('id'),
            ),
        );
    }

    protected function driverRule(): Exists
    {
        return Rule::exists('users', 'id')->where(static function ($query): void {
            $query->whereIn('id', Driver::query()->where('status', 'active')->whereNotNull('user_id')->select('user_id'));
        });
    }
}
