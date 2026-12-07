<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'layout_data'])]
class SeatLayoutTemplate extends Model
{
    protected function casts(): array
    {
        return [
            'layout_data' => 'array',
        ];
    }
}
