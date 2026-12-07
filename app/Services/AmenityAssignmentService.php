<?php

namespace App\Services;

use App\Models\Amenity;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Validation\ValidationException;

class AmenityAssignmentService
{
    /**
     * @param  list<int|string>  $amenityIds
     */
    public function sync(
        MorphToMany $relation,
        array $amenityIds,
        string $moduleKey,
    ): void {
        $requestedIds = array_values(array_unique(array_map('intval', $amenityIds)));
        $activeIds = Amenity::query()
            ->availableForModule($moduleKey)
            ->whereKey($requestedIds)
            ->lockForUpdate()
            ->pluck('id')
            ->all();

        if (count($activeIds) !== count($requestedIds)) {
            throw ValidationException::withMessages([
                'amenity_ids' => 'Choose only active amenities available for this module.',
            ]);
        }

        $inactiveAssignedIds = $relation
            ->where('amenities.status', 'inactive')
            ->pluck('amenities.id')
            ->all();

        $relation->sync(array_values(array_unique([
            ...$requestedIds,
            ...$inactiveAssignedIds,
        ])));
    }
}
