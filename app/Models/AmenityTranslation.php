<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['amenity_id', 'locale', 'name', 'description'])]
class AmenityTranslation extends Model
{
    public function amenity(): BelongsTo
    {
        return $this->belongsTo(Amenity::class);
    }
}
