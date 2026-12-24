<?php

namespace App\Models;

use App\Enums\RequestStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'customer_profile_id',
    'preferred_province_id',
    'preferred_district_id',
    'preferred_city_id',
    'property_category_id',
    'budget_min',
    'budget_max',
    'currency',
    'land_size_min',
    'land_size_max',
    'measurement_unit',
    'purpose',
    'additional_requirements',
    'status',
])]
class BuyRequest extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'budget_min' => 'decimal:2',
            'budget_max' => 'decimal:2',
            'land_size_min' => 'decimal:4',
            'land_size_max' => 'decimal:4',
            'status' => RequestStatus::class,
        ];
    }

    public function customerProfile(): BelongsTo
    {
        return $this->belongsTo(CustomerProfile::class);
    }

    public function preferredProvince(): BelongsTo
    {
        return $this->belongsTo(Province::class);
    }

    public function preferredDistrict(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function preferredCity(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function propertyCategory(): BelongsTo
    {
        return $this->belongsTo(PropertyCategory::class);
    }
}
