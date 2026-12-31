<?php

namespace App\Models;

use App\Enums\MeasurementUnit;
use App\Enums\RequestStatus;
use App\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'customer_profile_id',
    'owner_name',
    'contact_phone',
    'contact_email',
    'city_id',
    'property_address',
    'land_size',
    'measurement_unit',
    'expected_price',
    'currency',
    'description',
    'verification_status',
    'status',
    'verified_by',
    'assigned_staff_id',
    'internal_notes',
])]
class SellRequest extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'land_size' => 'decimal:4',
            'expected_price' => 'decimal:2',
            'measurement_unit' => MeasurementUnit::class,
            'verification_status' => VerificationStatus::class,
            'status' => RequestStatus::class,
        ];
    }

    public function customerProfile(): BelongsTo
    {
        return $this->belongsTo(CustomerProfile::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function assignedStaff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_staff_id');
    }
}
