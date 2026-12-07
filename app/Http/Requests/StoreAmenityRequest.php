<?php

namespace App\Http\Requests;

use App\Models\Amenity;
use App\Models\AmenityCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAmenityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->slug === 'admin'
            && $this->user()?->role?->is_active === true;
    }

    public function rules(): array
    {
        $slug = Rule::unique('amenities', 'slug');
        $name = Rule::unique('amenities', 'name');
        $amenity = $this->route('amenity');

        if ($amenity instanceof Amenity) {
            $slug->ignore($amenity);
            $name->ignore($amenity);
        }

        return [
            'name' => ['required', 'string', 'max:120', $name],
            'slug' => ['nullable', 'string', 'max:140', 'alpha_dash:ascii', $slug],
            'description' => ['nullable', 'string', 'max:2000'],
            'category_id' => ['nullable', 'integer', 'exists:amenity_categories,id'],
            'icon' => ['nullable', 'string', Rule::in(array_keys(config('amenities.icons')))],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'extensions:jpg,jpeg,png,webp,svg', 'max:2048'],
            'modules' => ['required', 'array', 'min:1', 'max:30'],
            'modules.*' => ['required', 'string', 'distinct', Rule::in(array_keys(config('amenities.modules')))],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'remove_image' => ['nullable', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('category_id') || ! $this->filled('category_id')) {
                    return;
                }

                $categoryId = $this->integer('category_id');
                $existingAmenity = $this->route('amenity');
                $isExistingInactiveCategory = $existingAmenity instanceof Amenity
                    && (int) $existingAmenity->category_id === $categoryId;
                $categoryIsActive = AmenityCategory::query()
                    ->whereKey($categoryId)
                    ->where('status', 'active')
                    ->exists();

                if (! $categoryIsActive && ! $isExistingInactiveCategory) {
                    $validator->errors()->add('category_id', 'Choose an active amenity category.');
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('slug')) {
            $this->merge(['slug' => Str::slug((string) $this->input('slug'))]);
        }
    }
}
