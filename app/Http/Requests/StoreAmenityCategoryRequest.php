<?php

namespace App\Http\Requests;

use App\Models\AmenityCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreAmenityCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->slug === 'admin'
            && $this->user()?->role?->is_active === true;
    }

    public function rules(): array
    {
        $slug = Rule::unique('amenity_categories', 'slug');
        $name = Rule::unique('amenity_categories', 'name');
        $category = $this->route('amenity_category');

        if ($category instanceof AmenityCategory) {
            $slug->ignore($category);
            $name->ignore($category);
        }

        return [
            'name' => ['required', 'string', 'max:100', $name],
            'slug' => ['nullable', 'string', 'max:120', 'alpha_dash:ascii', $slug],
            'description' => ['nullable', 'string', 'max:1000'],
            'icon' => ['nullable', 'string', Rule::in(array_keys(config('amenities.icons')))],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('slug')) {
            $this->merge(['slug' => Str::slug((string) $this->input('slug'))]);
        }
    }
}
