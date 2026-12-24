<?php

namespace App\Models;

use App\Enums\SiteVisitStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['customer_profile_id', 'property_id', 'inquiry_id', 'assigned_staff_id', 'requested_at', 'status', 'notes'])]
class SiteVisit extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'status' => SiteVisitStatus::class,
        ];
    }

    public function customerProfile(): BelongsTo
    {
        return $this->belongsTo(CustomerProfile::class);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }

    public function assignedStaff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_staff_id');
    }
}
