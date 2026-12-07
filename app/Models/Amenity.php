<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

#[Fillable([
    'category_id',
    'name',
    'slug',
    'description',
    'icon',
    'image',
    'status',
    'sort_order',
    'is_custom',
])]
class Amenity extends Model
{
    protected function casts(): array
    {
        return [
            'is_custom' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<AmenityCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(AmenityCategory::class);
    }

    /**
     * @return HasMany<AmenityModule, $this>
     */
    public function modules(): HasMany
    {
        return $this->hasMany(AmenityModule::class);
    }

    /**
     * @return HasMany<AmenityAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(AmenityAssignment::class);
    }

    /**
     * @return MorphToMany<Bus, $this>
     */
    public function buses(): MorphToMany
    {
        return $this->morphedByMany(Bus::class, 'amenitable', 'amenity_assignments')->withTimestamps();
    }

    /**
     * @return MorphToMany<Tour, $this>
     */
    public function tours(): MorphToMany
    {
        return $this->morphedByMany(Tour::class, 'amenitable', 'amenity_assignments')->withTimestamps();
    }

    /**
     * @param  Builder<Amenity>  $query
     * @return Builder<Amenity>
     */
    public function scopeAvailableForModule(Builder $query, string $moduleKey): Builder
    {
        return $query->where('status', 'active')
            ->whereHas('modules', fn (Builder $modules) => $modules->where('module_key', $moduleKey));
    }
}
