<?php

namespace App\Models;

use App\Enums\InquirySource;
use App\Enums\InquiryStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'customer_profile_id',
    'property_id',
    'contact_name',
    'contact_email',
    'contact_phone',
    'message',
    'source',
    'status',
    'follow_up_at',
    'converted_at',
])]
class Inquiry extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'source' => InquirySource::class,
            'status' => InquiryStatus::class,
            'follow_up_at' => 'datetime',
            'converted_at' => 'datetime',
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

    public function notes(): HasMany
    {
        return $this->hasMany(InquiryNote::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(InquiryAttachment::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(InquiryMessage::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(InquiryAssignment::class);
    }

    public function latestAssignment(): HasOne
    {
        return $this->hasOne(InquiryAssignment::class)->latestOfMany('assigned_at');
    }

    public function assignedStaff(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'inquiry_assignments', 'inquiry_id', 'staff_id')
            ->withPivot(['assigned_by', 'assigned_at', 'unassigned_at'])
            ->withTimestamps();
    }
}
