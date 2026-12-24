<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug'])]
class Province extends Model
{
    public function districts(): HasMany
    {
        return $this->hasMany(District::class);
    }

    public function buyRequests(): HasMany
    {
        return $this->hasMany(BuyRequest::class, 'preferred_province_id');
    }
}
