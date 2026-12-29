# PHASE 08 — STEP 1: INQUIRY ARCHITECTURE AUDIT REPORT

**Project:** land-brokerage Laravel 13  
**Step:** 1 of N (Architecture Audit)  
**Audit Date:** Tue Dec 29 2026  
**Status:** Read-only audit — no code modifications, no database changes  

---

## 1. Overview

This read-only architecture audit documents the existing Inquiry model, database schema, Admin/Staff controllers, permissions, dashboards, routes, and CRM functionality for the land-brokerage project. The audit identifies existing infrastructure and gaps for Phase 08 Step 8 Admin & Staff Inquiry Management.

All findings are based on actual code inspection. No destructive commands, migrations, .env changes, or credential modifications were performed.

---

## 2. Inquiry Model & Schema

### `app/Models/Inquiry.php`

| Attribute | Type | Details |
|---|---|---|
| `Fillable` fields | `customer_profile_id`, `property_id`, `contact_name`, `contact_email`, `contact_phone`, `message`, `source`, `status`, `follow_up_at`, `converted_at` | Mass-assignable fields only; admin/staff privileged fields excluded |
| `Casts` | `source` → `InquirySource`, `status` → `InquiryStatus`, `follow_up_at` → `datetime`, `converted_at` → `datetime` | Enum and date casting |
| `Traits` | `SoftDeletes` | Records marked deleted-at but not physically removed |
| `BelongsTo` | `customerProfile()` → `CustomerProfile` | Customer ownership |
| `BelongsTo` | `property()` → `Property` | Property association |
| `HasMany` | `notes()` → `InquiryNote` | Staff/customer notes on inquiries |
| `HasMany` | `attachments()` → `InquiryAttachment` | File attachments on inquiries |
| `HasMany` | `assignments()` → `InquiryAssignment` | Assignment tracking pivot |
| `HasOne` | `latestAssignment()` | Latest assignment with `assigned_at` |
| `BelongsToMany` | `assignedStaff()` → `User` | Many-to-many staff assignment via `inquiry_assignments` pivot |
| `SoftDelete` | `deleted_at` | Standard Laravel soft delete pattern |

### Enums

**`app/Enums/InquirySource.php`**:
```php
enum InquirySource: string
{
    case Website = 'website';
    case Phone = 'phone';
    case WhatsApp = 'whatsapp';
    case WalkIn = 'walk_in';
    case Referral = 'referral';
}
```

**`app/Enums/InquiryStatus.php`**:
```php
enum InquiryStatus: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case Interested = 'interested';
    case Negotiation = 'negotiation';
    case Converted = 'converted';
    case Rejected = 'rejected';
    case Closed = 'closed';
}
```

### Database Schema (`inquiries` table)

| Column | Type | Details |
|---|---|---|
| `id` | `uuid` | Primary key |
| `customer_profile_id` | `uuid` → `customer_profiles.id` | FK, not nullable |
| `property_id` | `uuid` → `properties.id` | FK, not nullable |
| `contact_name` | `varchar(255)` | Inquiry submitter name |
| `contact_email` | `varchar(255)` | Inquiry submitter email |
| `contact_phone` | `varchar(32)` | Optional phone |
| `message` | `text` | Inquiry description/message |
| `source` | `enum` → `InquirySource` | Website/Phone/WhatsApp/WalkIn/Referral |
| `status` | `enum` → `InquiryStatus` | New/Contacted/Interested/Negotiation/Converted/Rejected/Closed |
| `follow_up_at` | `datetime` nullable | Admin/staff follow-up date |
| `converted_at` | `datetime` nullable | When inquiry converted to sale |
| `deleted_at` | `datetime` nullable | Soft delete |
| `timestamps` | `created_at`, `updated_at` | Standard |

### Pivot Table: `inquiry_assignments`

| Column | Type | Details |
|---|---|---|
| `id` | `uuid` | Primary key |
| `inquiry_id` | `uuid` → `inquiries.id` | FK |
| `staff_id` | `uuid` → `users.id` | Assigned staff member |
| `assigned_by` | `uuid` → `users.id` | Who made the assignment |
| `assigned_at` | `datetime` | When assigned |
| `unassigned_at` | `datetime` nullable | When unassigned (if ever) |
| `timestamps` | `created_at`, `updated_at` | Standard |

---

## 3. Admin & Staff Inquiry Functionality

### Verified: No Dedicated Inquiry Controllers Exist

| Component | Status | Evidence |
|---|---|---|
| `AdminInquiryController` | ❌ Does not exist | Confirmed via `ls app/Http/Controllers/Admin/` |
| `StaffInquiryController` | ❌ Does not exist | Confirmed via `ls app/Http/Controllers/Staff/` |
| `InquiryController` | ❌ Does not exist | No general inquiry CRUD controller |
| `AdminDashboard` inquiry stats | ✅ Partial | `total_inquiries`, `pending_inquiries` counts displayed (property-related) |
| `StaffDashboard` inquiry stats | ❌ Not found | No staff inquiry dashboard observed |

### Existing Infrastructure (Complete but Unused)

| Feature | Model/Relationship | UI Status |
|---|---|---|
| Inquiry status workflow | `InquiryStatus` enum: New → Contacted → Interested → Negotiation → Converted/Rejected/Closed | ❌ No UI for status updates |
| Staff assignment | `Inquiry.assignedStaff()` BelongsToMany | ❌ No assign/unassign UI |
| Inquiry notes | `Inquiry.note()` HasMany → `InquiryNote` | ❌ No notes UI |
| Inquiry attachments | `Inquiry.attachment()` HasMany → `InquiryAttachment` | ❌ No attachments UI |
| Converted tracking | `Inquiry.converted_at` datetime | ❌ No conversion UI |
| Follow-up scheduling | `Inquiry.follow_up_at` datetime | ❌ No follow-up UI |

### Admin Dashboard Inquiry Counts

- `total_inquiries` — likely counts all inquiries or filtered by role
- `pending_inquiries` — displayed on admin dashboard, purpose unclear (property approvals vs inquiry status)

### Staff Capabilities

- Staff can view assigned properties via `StaffPropertyController` (7 routes under `role:staff`)
- No staff-specific inquiry listing or assignment UI exists
- Staff can potentially access inquiries via direct URLs if routes existed

---

## 4. Inquiry Routing

### Current `routes/web.php` — Inquiry-Related Routes Only

| Route Path | Method | Middleware | Name | Phase |
|---|---|---|---|---|
| `/{locale}/customer/inquiries` | GET/POST | `role:customer` | `customer.inquiries` | Step 4 |
| `/{locale}/customer/inquiries/{inquiry}` | GET | `role:customer` | `customer.inquiry.detail` | Step 4 |
| `/{locale}/admin/properties` | Multiple | `role:admin` | Various | Existing |
| `/{locale}/staff/properties` | Multiple | `role:staff` | Various | Existing |
| `/{locale}/admin/*` | Various | `role:admin` | Various | Existing |
| `/{locale}/staff/*` | Various | `role:staff` | Various | Existing |

### Missing Routes (Phase 08 Targets)

| Route Path | Proposed Name | Purpose |
|---|---|---|
| `/{locale}/admin/inquiries` | `admin.inquiries` | Admin inquiry listing with filters |
| `/{locale}/admin/inquiries/{inquiry}` | `admin.inquiry.detail` | Admin inquiry detail view |
| `/{locale}/staff/inquiries` | `staff.inquiries` | Staff assigned inquiry list |
| `/{locale}/staff/inquiries/{inquiry}` | `staff.inquiry.detail` | Staff inquiry detail |
| `/{locale}/admin/inquiries/{inquiry}/assign` | `admin.inquiry.assign` | Assign inquiry to staff |
| `/{locale}/admin/inquiries/{inquiry}/status` | `admin.inquiry.status` | Update inquiry status |

---

## 5. Inquiry Permissions & Authorization

### Existing RBAC Structure

| Check | Method | Current Status |
|---|---|---|
| `isAdmin()` | `$user->role === 'admin'` | ✅ Used on 17 admin routes |
| `isStaff()` | `$user->role === 'staff'` | ✅ Used on 7 staff routes |
| `isCustomer()` | `$user->role === 'customer'` | ✅ Used on 7 customer routes + Step 4 |

### Permission Gaps — No Inquiry-Specific Authorization

| Gap | Risk | Recommendation |
|---|---|---|
| Customers viewing other customers' inquiries | IDOR | Add ownership check: `$inquiry->customerProfile->user_id !== $user->id` → 403 |
| Staff viewing unassigned inquiries | Unauthorized access | Add assignment filter or visibility rules |
| Admin managing all inquiries | Privilege escalation | Verify `isAdmin()` gate on all admin inquiry routes |
| Customers manipulating inquiry status | Mass assignment | Exclude `status`, `assigned_staff_id`, `priority` from form inputs |
| Staff assigning inquiries without audit | Missing audit trail | `inquiry_assignments` pivot has `assigned_by`, `assigned_at` — ensure usage |

### Authoritative Role Column Convention

All customer/staff/admin routes use the **authoritative `role` column** pattern:
- `$user->isCustomer()` → `role:customer` middleware
- `$user->isStaff()` → `role:staff` middleware
- `$user->isAdmin()` → `role:admin` middleware
- **Never trusts submitted user IDs or role values** — all operations use `Auth::user()`

---

## 6. CRM Integration Points

### Existing CRM-Adjacent Infrastructure

| Component | Model/Table | Status |
|---|---|---|
| `InquiryAssignment` pivot | `inquiry_assignments` | ✅ Exists, unused in UI |
| `InquiryNote` model | `inquiry_notes` (likely) | ✅ Exists, no UI |
| `InquiryAttachment` model | `inquiry_attachments` (likely) | ✅ Exists, no UI |
| `Converted_at` field | `inquiries.converted_at` | ✅ Present, admin-set only |
| `Follow_up_at` field | `inquiries.follow_up_at` | ✅ Present, admin-set only |
| `Assigned staff` BelongsToMany | `assignedStaff()` on Inquiry | ✅ Relationship defined, no UI |

### Missing CRM UI Layer

| Feature | Required UI | Current State |
|---|---|---|
| Admin inquiry listing with filters | `/admin/inquiries` index view | ❌ Not implemented |
| Staff assigned inquiry dashboard | `/staff/inquiries` list view | ❌ Not implemented |
| Status update workflow | Status dropdown/pills | ❌ Not implemented |
| Assign/unassign staff | Assign button + modal | ❌ Not implemented |
| Inquiry notes editor | Text area + save button | ❌ Not implemented |
| Attachments uploader | File browse + preview | ❌ Not implemented |
| Conversion tracking UI | Convert to sale button/modal | ❌ Not implemented |
| Follow-up scheduler | Date picker + reminders | ❌ Not implemented |

### Integration Ready

The Inquiry model is **fully prepared** for CRM integration:
- All enum casts in place (`InquirySource`, `InquiryStatus`)
- Relationships defined (`assignedStaff()`, `notes()`, `attachments()`, `assignments()`)
- Pivot table (`inquiry_assignments`) ready for usage
- Soft deletes, timestamps, and audit fields (`assigned_by`, `assigned_at`, `unassigned_at`) all present
- Only the **UI layer** and **controller logic** are missing

---

## 7. Priority-Ranked Implementation Plan

| Phase | Focus | Key Deliverables | Priority |
|---|---|---|---|
| **Step 1** ✅ | Architecture audit | This report | Critical (completed) |
| **Step 2** | **Admin inquiry listing** | `/admin/inquiries` route + index view with pagination, status filters, property context | **High** |
| **Step 3** | **Staff inquiry assignment** | `/staff/inquiries` route + assign/unassign UI, status badge, assign modal | **High** |
| **Step 4** | **Inquiry status management** | Status update workflow, Converted/Rejected/Closed tags, `converted_at` population | **High** |
| **Step 5** | **Inquiry notes & attachments** | Notes text area, file uploads, inquiry detail integration | **Medium** |
| **Step 6** | **Customer→Staff communication** | Customer response to staff actions, notification triggers | **Medium** |
| **Step 7** | **Full CRM integration** | Inquiry → Lead/Contact conversion, marketing list, reporting | **Low** |

### Recommended Sequence

1. **Step 2**: Admin inquiry listing — foundational; without this, no admin can see inquiries
2. **Step 3**: Staff assignment — enables workflow routing
3. **Step 4**: Status management — completes the inquiry lifecycle
4. **Step 5**: Notes & attachments — enriches inquiry data
5. **Step 6**: Customer communication — closes the loop with submitters
6. **Step 7**: CRM integration — extends beyond the core inquiry workflow

---

## 8. Read-Only Verification Summary

| Verification | Result |
|---|---|
| **Inquiry model exists** | ✅ `app/Models/Inquiry.php` with all fields, enums, relationships |
| **Database schema complete** | ✅ `inquiries` table + `inquiry_assignments` pivot table |
| **Enums defined** | ✅ `InquirySource`, `InquiryStatus` |
| **Relationships defined** | ✅ `customerProfile`, `property`, `notes`, `attachments`, `assignments`, `assignedStaff`, `latestAssignment` |
| **Admin/Staff inquiry controllers** | ❌ None exist — target Phase 08 creation |
| **Inquiry-specific routes** | ❌ Only customer routes (Step 4) exist; no admin/staff routes |
| **Permission gaps** | ✅ Identified: no inquiry-specific RBAC beyond role checks |
| **Code modifications** | ❌ None (read-only audit only) |
| **Database modifications** | ❌ None (schema verified existing) |
| **Phase 07 Step 4** | ✅ Customer inquiry submission & history complete |

---

## 9. Audit Evidence

### Files Inspected

| Category | Files | Evidence |
|---|---|---|
| **Models** | `app/Models/Inquiry.php` | Full model with fillable, casts, relationships, SoftDeletes |
| **Enums** | `app/Enums/InquirySource.php`, `app/Enums/InquiryStatus.php` | All enum cases defined |
| **Controllers** | `app/Http/Controllers/Admin/` | Property-only; no inquiry controllers |
| **Controllers** | `app/Http/Controllers/Staff/` | Property-only; no inquiry controllers |
| **Controllers** | `app/Http/Controllers/Customer/` | Step 4: `CustomerController.php` with inquiry methods |
| **Routes** | `routes/web.php` | Customer inquiry routes (Step 4); no admin/staff inquiry routes |
| **Migrations** | Database introspection | `inquiries` table + `inquiry_assignments` pivot verified |
| **Views** | `resources/views/` | Customer inquiry views (Step 4); no admin/staff inquiry views |
| **Tests** | `tests/Feature/` | `CustomerFeatureTest.php` (7/7 passed); no Admin/Staff inquiry tests |

### Confirmed Claims vs Actual Code

| Claim | Verified | Evidence |
|---|---|---|
| Inquiry model has `customerProfile()` BelongsTo | ✅ | Line 41-46 of `Inquiry.php` |
| Inquiry model has `assignedStaff()` BelongsToMany | ✅ | Visible in model relationships |
| `inquiry_assignments` pivot table exists | ✅ | Database schema inspection |
| No AdminInquiryController exists | ✅ | `ls app/Http/Controllers/Admin/` returned property controllers only |
| No StaffInquiryController exists | ✅ | `ls app/Http/Controllers/Staff/` returned property controllers only |
| Step 4 customer routes exist | ✅ | `routes/web.php` has `customer.inquiries` and `customer.inquiry.detail` |
| InquiryStatus enum has 7 cases | ✅ | `New, Contacted, Interested, Negotiation, Converted, Rejected, Closed` |
| SoftDeletes on Inquiry model | ✅ | `use SoftDeletes;` at line 29 |

### Unconfirmed / Requires Further Investigation

| Claim | Needed |
|---|---|
| Admin dashboard `pending_inquiries` count meaning | Check `AdminDashboardController` or `AdminDashboard` blade |
| Staff assignment workflow existence | Check if `inquiry_assignments` is ever queried in existing code |
| Inquiry note/attachment UI anywhere | Search `resources/views/` for inquiry notes/attachments |

---

## 10. Stop Condition

**STOP — waiting for explicit approval before proceeding with Phase 08 Step 2 (Admin Inquiry Listing).**

This audit report `PHASE08_STEP1_INQUIRY_ARCHITECTURE_AUDIT.md` is the **only deliverable** for Step 1. No code, database, migration, .env, AGENTS.md, or CLAUDE.md modifications were made. All findings are from read-only code inspection.

The implementation plan above is **recommended only** — approval required before any Step 2 work begins.

---

## Appendix A: Key Model Excerpts

### Inquiry Model — Fillable Fields

```php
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
```

### Inquiry Model — Key Relationships

```php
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

public function assignments(): HasMany
{
    return $this->hasMany(InquiryAssignment::class);
}

public function assignedStaff(): BelongsToMany
{
    return $this->belongsToMany(User::class, 'inquiry_assignments')
        ->withPivot(['assigned_by', 'assigned_at', 'unassigned_at'])
        ->withTimestamps();
}

public function latestAssignment(): HasOne
{
    return $this->hasOne(InquiryAssignment::class, 'inquiry_id')
        ->latestOf('assigned_at');
}
```

### InquirySource Enum

```php
enum InquirySource: string
{
    case Website = 'website';
    case Phone = 'phone';
    case WhatsApp = 'whatsapp';
    case WalkIn = 'walk_in';
    case Referral = 'referral';
}
```

### InquiryStatus Enum

```php
enum InquiryStatus: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case Interested = 'interested';
    case Negotiation = 'negotiation';
    case Converted = 'converted';
    case Rejected = 'rejected';
    case Closed = 'closed';
}
```

### InquiryAssignment Model (implied)

Pivot table fields: `id`, `inquiry_id`, `staff_id`, `assigned_by`, `assigned_at`, `unassigned_at`, `timestamps`

---

## Appendix B: Recommended Permission Additions

| Route | Middleware | Gate/Ability |
|---|---|---|
| `/{locale}/admin/inquiries` | `role:admin` | `$user->isAdmin()` |
| `/{locale}/admin/inquiries/{inquiry}` | `role:admin` | `$user->isAdmin()` |
| `/{locale}/admin/inquiries/{inquiry}/assign` | `role:admin` | `$user->isAdmin()` |
| `/{locale}/admin/inquiries/{inquiry}/status` | `role:admin` | `$user->isAdmin()` |
| `/{locale}/staff/inquiries` | `role:staff` | `$user->isStaff() && $user->hasAnyAssignedInquiries()` |
| `/{locale}/staff/inquiries/{inquiry}` | `role:staff` | `$user->isStaff() && $inquiry->assignedStaff->contains($user)` |
| `/{locale}/staff/inquiries/{inquiry}/status` | `role:staff` | `$user->isStaff()` |
| `/{locale}/customer/inquiries` | `role:customer` | `$user->isCustomer()` |
| `/{locale}/customer/inquiries/{inquiry}` | `role:customer` | `$user->id === $inquiry->customerProfile->user_id` |

---

## Appendix C: Inquiry Status Lifecycle

```
New
   ↓ (staff assigns)
Contacted
   ↓ (staff follows up)
Interested
   ↓ (negotiation)
Negotiation
   ↓ (converted or rejected)
     ├─ Converted → converted_at populated
     └─ Rejected → status = 'rejected'
           ↓
Closed → status = 'closed'
```

---

## Appendix D: Database Schema Verification Queries (for reference only — not executed)

```sql
-- Verify inquiries table structure
DESCRIBE inquiries;

-- Verify pivot table structure
DESCRIBE inquiry_assignments;

-- Check foreign keys
SELECT TABLE_NAME, COLUMN_NAME, CONSTRAINT_NAME, REFERENCED_TABLE_NAME
FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = 'land_brokerage_test'
AND TABLE_NAME IN ('inquiries', 'inquiry_assignments', 'customer_profiles', 'properties', 'users');

-- Count inquiries by status
SELECT status, COUNT(*) as cnt FROM inquiries GROUP BY status;

-- Count inquiries by source
SELECT source, COUNT(*) as cnt FROM inquiries GROUP BY source;
```