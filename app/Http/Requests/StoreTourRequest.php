<?php

namespace App\Http\Requests;

use App\Models\Amenity;
use App\Models\Driver;
use App\Models\Role;
use App\Models\Tour;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Validator;

class StoreTourRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->role?->slug === 'admin'
            && $this->user()?->role?->is_active === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $tourCode = Rule::unique('tours', 'tour_code');
        if ($this->route('tour') instanceof Tour) {
            $tourCode->ignore($this->route('tour'));
        }

        return [
            'tour_name' => ['required', 'string', 'max:160'],
            'tour_code' => ['required', 'string', 'max:40', 'alpha_dash:ascii', $tourCode],
            'description' => ['nullable', 'string', 'max:5000'],
            'category' => ['required', Rule::in(['regular_service', 'express_service', 'special_tour', 'seasonal_tour', 'devotional_tour', 'charter_service'])],
            'journey_type' => ['required', Rule::in(['one_way', 'round_trip'])],
            'status' => ['required', Rule::in(['draft', 'scheduled', 'published'])],
            'bus_id' => ['required', 'integer', 'exists:buses,id'],
            'main_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'gallery_images' => ['nullable', 'array', 'max:4'],
            'gallery_images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_images' => ['nullable', 'array', 'max:4'],
            'remove_images.*' => ['integer', 'distinct', 'exists:tour_images,id'],
            'remove_main_image' => ['nullable', 'boolean'],
            'amenity_ids' => ['nullable', 'array', 'max:50'],
            'amenity_ids.*' => ['integer', 'distinct', 'exists:amenities,id'],
            'primary_driver_id' => ['nullable', 'integer', $this->driverRule()],
            'secondary_driver_id' => ['nullable', 'integer', 'different:primary_driver_id', $this->driverRule()],
            'conductor_id' => ['nullable', 'integer', $this->staffRule('conductor')],
            'journey_date' => ['required', 'date'],
            'departure_date' => ['required', 'date'],
            'departure_time' => ['required', 'date_format:H:i'],
            'arrival_date' => ['required', 'date'],
            'arrival_time' => ['required', 'date_format:H:i'],
            'reporting_time' => ['nullable', 'date_format:H:i'],
            'boarding_start_time' => ['nullable', 'date_format:H:i'],
            'boarding_closing_time' => ['nullable', 'date_format:H:i'],
            'source' => ['nullable', 'required_without:stops', 'string', 'max:160'],
            'destination' => ['nullable', 'required_with:source', 'string', 'max:160'],
            'driver_instructions' => ['nullable', 'string', 'max:2000'],
            'distance_km' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'estimated_duration_minutes' => ['nullable', 'integer', 'min:1', 'max:10080'],
            'base_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'online_payment_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'seater_price' => ['nullable', 'numeric', 'min:0'],
            'sleeper_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'semi_sleeper_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'upper_deck_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'lower_deck_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'ladies_seat_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'individual_seat_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'child_ticket_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'stops' => ['nullable', 'array', 'max:100'],
            'stops.*.stop_name' => ['required', 'string', 'max:160'],
            'stops.*.stop_sequence' => ['required', 'integer', 'min:1'],
            'stops.*.address' => ['nullable', 'string', 'max:255'],
            'stops.*.pickup_enabled' => ['nullable', 'boolean'],
            'stops.*.drop_enabled' => ['nullable', 'boolean'],
            'stops.*.expected_arrival_time' => ['nullable', 'date_format:H:i'],
            'stops.*.expected_departure_time' => ['nullable', 'date_format:H:i'],
            'stops.*.boarding_instructions' => ['nullable', 'string', 'max:1000'],
            'stops.*.boarding_contact_number' => ['nullable', 'string', 'max:30'],
            'pricing_rules' => ['nullable', 'array', 'max:300'],
            'pricing_rules.*.boarding_stop_id' => ['nullable', 'integer'],
            'pricing_rules.*.dropping_stop_id' => ['nullable', 'integer'],
            'pricing_rules.*.seat_type' => ['nullable', 'string', 'max:40'],
            'pricing_rules.*.pricing_category' => ['nullable', 'string', 'max:40'],
            'pricing_rules.*.seat_number' => ['nullable', 'string', 'max:40'],
            'pricing_rules.*.price' => ['required', 'numeric', 'min:0', 'max:99999999'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['departure_date', 'departure_time', 'arrival_date', 'arrival_time', 'boarding_closing_time', 'reporting_time'])) {
                    return;
                }

                $departure = Carbon::createFromFormat('Y-m-d H:i', $this->input('departure_date').' '.$this->input('departure_time'));
                $arrival = Carbon::createFromFormat('Y-m-d H:i', $this->input('arrival_date').' '.$this->input('arrival_time'));

                if (! $arrival->greaterThan($departure)) {
                    $validator->errors()->add('arrival_time', 'Arrival must be after departure.');
                }

                if ($this->filled('boarding_closing_time')) {
                    $closing = Carbon::createFromFormat('Y-m-d H:i', $this->input('departure_date').' '.$this->input('boarding_closing_time'));
                    if (! $closing->lessThan($departure)) {
                        $validator->errors()->add('boarding_closing_time', 'Boarding closing time must be before departure.');
                    }
                }

                if ($this->filled('reporting_time')) {
                    $reporting = Carbon::createFromFormat('Y-m-d H:i', $this->input('departure_date').' '.$this->input('reporting_time'));
                    if (! $reporting->lessThan($departure)) {
                        $validator->errors()->add('reporting_time', 'Reporting time must be before departure.');
                    }
                }
            },
            function (Validator $validator): void {
                if (collect($validator->errors()->keys())->contains(
                    fn (string $key): bool => Str::startsWith($key, 'amenity_ids'),
                )) {
                    return;
                }

                $amenityIds = $this->input('amenity_ids', []);

                if ($amenityIds !== [] && Amenity::query()->availableForModule('tour')->whereKey($amenityIds)->count() !== count($amenityIds)) {
                    $validator->errors()->add('amenity_ids', 'Choose only active amenities available for tours.');
                }
            },
            function (Validator $validator): void {
                if (collect($validator->errors()->keys())->contains(
                    fn (string $key): bool => Str::startsWith($key, ['gallery_images', 'remove_images']),
                )) {
                    return;
                }

                $tour = $this->route('tour');
                $removeImageIds = $this->input('remove_images', []);

                if (! $tour instanceof Tour && $removeImageIds !== []) {
                    $validator->errors()->add('remove_images', 'Images can only be removed when editing a tour.');

                    return;
                }

                $remainingImageCount = 0;
                if ($tour instanceof Tour) {
                    $matchingRemovalCount = $tour->images()->whereKey($removeImageIds)->count();
                    if ($matchingRemovalCount !== count($removeImageIds)) {
                        $validator->errors()->add('remove_images', 'Choose only images belonging to this tour.');

                        return;
                    }

                    $remainingImageCount = $tour->images()->count() - $matchingRemovalCount;
                }

                if ($remainingImageCount + count($this->file('gallery_images', [])) > 4) {
                    $validator->errors()->add('gallery_images', 'A tour can have at most four secondary images.');
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('tour_code')) {
            $this->merge(['tour_code' => Str::upper(trim((string) $this->input('tour_code')))]);
        }

        if ($this->filled('departure_date')) {
            $this->merge(['journey_date' => $this->input('departure_date')]);
        }
    }

    private function staffRule(string $roleSlug): Exists
    {
        return Rule::exists('users', 'id')->where(
            fn ($query) => $query->whereIn(
                'role_id',
                Role::query()->where('slug', $roleSlug)->select('id'),
            ),
        );
    }

    private function driverRule(): Exists
    {
        return Rule::exists('users', 'id')->where(static function ($query): void {
            $query->whereIn('id', Driver::query()->where('status', 'active')->whereNotNull('user_id')->select('user_id'));
        });
    }
}
