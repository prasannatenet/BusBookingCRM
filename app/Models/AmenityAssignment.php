<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['amenity_id', 'amenitable_id', 'amenitable_type', 'assignment_type'])]
class AmenityAssignment extends Model
{
    /**
     * @return BelongsTo<Amenity, $this>
     */
    public function amenity(): BelongsTo
    {
        return $this->belongsTo(Amenity::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function amenitable(): MorphTo
    {
        return $this->morphTo();
    }
}
