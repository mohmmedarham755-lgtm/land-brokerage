<?php

namespace App\Models;

use App\Enums\AvailabilityStatus;
use App\Enums\ListingType;
use App\Enums\MeasurementUnit;
use App\Enums\PropertyType;
use App\Enums\PublicationStatus;
use App\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'reference_number',
    'property_category_id',
    'city_id',
    'title',
    'description',
    'address',
    'land_size',
    'measurement_unit',
    'price',
    'currency',
    'property_type',
    'listing_type',
    'latitude',
    'longitude',
    'road_access',
    'water_available',
    'electricity_available',
    'ownership_verification_status',
    'publication_status',
    'availability_status',
    'assigned_staff_id',
    'created_by',
    'published_at',
])]
class Property extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'land_size' => 'decimal:4',
            'price' => 'decimal:2',
            'measurement_unit' => MeasurementUnit::class,
            'property_type' => PropertyType::class,
            'listing_type' => ListingType::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'road_access' => 'boolean',
            'water_available' => 'boolean',
            'electricity_available' => 'boolean',
            'ownership_verification_status' => VerificationStatus::class,
            'publication_status' => PublicationStatus::class,
            'availability_status' => AvailabilityStatus::class,
            'published_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(PropertyCategory::class, 'property_category_id');
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function assignedStaff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_staff_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function images(): HasMany
    {
        return $this->hasMany(PropertyImage::class);
    }

    public function translations(): HasMany
    {
        return $this->hasMany(PropertyTranslation::class);
    }

    public function features(): HasMany
    {
        return $this->hasMany(PropertyFeature::class);
    }

    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(Amenity::class)->withTimestamps();
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PropertyDocument::class);
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }

    public function siteVisits(): HasMany
    {
        return $this->hasMany(SiteVisit::class);
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function commissions(): HasMany
    {
        return $this->hasMany(Commission::class);
    }
}
