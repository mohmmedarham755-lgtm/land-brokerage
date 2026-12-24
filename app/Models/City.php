<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['district_id', 'name'])]
class City extends Model
{
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    public function buyRequests(): HasMany
    {
        return $this->hasMany(BuyRequest::class, 'preferred_city_id');
    }

    public function sellRequests(): HasMany
    {
        return $this->hasMany(SellRequest::class);
    }
}
