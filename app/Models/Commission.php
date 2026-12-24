<?php

namespace App\Models;

use App\Enums\CommissionStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'property_id',
    'staff_id',
    'rate_percent',
    'basis_amount',
    'amount',
    'currency',
    'status',
    'approved_at',
    'paid_at',
    'notes',
])]
class Commission extends Model
{
    protected function casts(): array
    {
        return [
            'rate_percent' => 'decimal:4',
            'basis_amount' => 'decimal:2',
            'amount' => 'decimal:2',
            'status' => CommissionStatus::class,
            'approved_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id');
    }
}
