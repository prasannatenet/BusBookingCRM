<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

trait HasAmenities
{
    protected static function bootHasAmenities(): void
    {
        static::deleting(static function (Model $model): void {
            $model->amenities()->detach();
        });
    }

    /**
     * @return MorphToMany<Amenity, $this>
     */
    public function amenities(): MorphToMany
    {
        return $this->morphToMany(Amenity::class, 'amenitable', 'amenity_assignments')->withTimestamps();
    }
}
