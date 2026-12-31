<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'role_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    public function assignedRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function hasRole(string $role): bool
    {
        // Compare using the enum's string value since role is cast to UserRole enum
        return $this->role->value === $role;
    }

    public function hasPermission(string $permission): bool
    {
        // Authoritative source: the 'role' column (cast to UserRole enum),
        // matching hasRole(), isAdmin(), isStaff(), isCustomer().
        // This ensures role-based and permission-based authorization cannot disagree.
        $roleValue = $this->role?->value;

        if (! $roleValue) {
            return false;
        }

        $role = Role::where('slug', $roleValue)->first();

        if (! $role) {
            return false;
        }

        return $role->permissions()->where('slug', $permission)->exists();
    }

    public function hasAnyPermission(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    public function hasAnyRole(array $roles): bool
    {
        foreach ($roles as $role) {
            if ($this->hasRole($role)) {
                return true;
            }
        }

        return false;
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    public function isStaff(): bool
    {
        return $this->hasRole('staff');
    }

    public function isCustomer(): bool
    {
        return $this->hasRole('customer');
    }

    public function legacyRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role', 'slug');
    }

    public function customerProfile(): HasOne
    {
        return $this->hasOne(CustomerProfile::class);
    }

    public function notificationPreferences(): HasMany
    {
        return $this->hasMany(NotificationPreference::class);
    }

    public function createdProperties(): HasMany
    {
        return $this->hasMany(Property::class, 'created_by');
    }

    public function assignedProperties(): HasMany
    {
        return $this->hasMany(Property::class, 'assigned_staff_id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function customerNotes(): HasMany
    {
        return $this->hasMany(CustomerNote::class, 'author_id');
    }

    public function inquiryNotes(): HasMany
    {
        return $this->hasMany(InquiryNote::class, 'author_id');
    }

    public function uploadedPropertyDocuments(): HasMany
    {
        return $this->hasMany(PropertyDocument::class, 'uploaded_by');
    }

    public function uploadedInquiryAttachments(): HasMany
    {
        return $this->hasMany(InquiryAttachment::class, 'uploaded_by');
    }

    public function inquiryAssignments(): HasMany
    {
        return $this->hasMany(InquiryAssignment::class, 'staff_id');
    }

    public function verifiedSellRequests(): HasMany
    {
        return $this->hasMany(SellRequest::class, 'verified_by');
    }

    public function assignedBuyRequests(): HasMany
    {
        return $this->hasMany(BuyRequest::class, 'assigned_staff_id');
    }

    public function assignedSellRequests(): HasMany
    {
        return $this->hasMany(SellRequest::class, 'assigned_staff_id');
    }

    public function siteVisits(): HasMany
    {
        return $this->hasMany(SiteVisit::class, 'assigned_staff_id');
    }

    public function favoriteProperties(): BelongsToMany
    {
        return $this->belongsToMany(Property::class, 'favorites')->withTimestamps();
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function commissions(): HasMany
    {
        return $this->hasMany(Commission::class, 'staff_id');
    }

    public function recordedPayments(): HasMany
    {
        return $this->hasMany(Payment::class, 'recorded_by');
    }

    public function recordedExpenses(): HasMany
    {
        return $this->hasMany(Expense::class, 'recorded_by');
    }
}
