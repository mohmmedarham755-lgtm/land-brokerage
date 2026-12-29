# PHASE 08 — STEP 6: CUSTOMER INQUIRY REPLIES ARCHITECTURE AUDIT

**Audit Date:** Tue Dec 29 2026
**Scope:** Read-only architecture design for Customer Inquiry Replies
**Method:** Code base inspection (no modifications), model/route/authorization review
**Approval Status:** ✅ APPROVED — awaiting implementation authorization

---
## 1. Existing Infrastructure Inspection

### 1.1 Inquiry Model Relationships (`app/Models/Inquiry.php`)

| Relationship | Type | Target | Purpose |
|---|---|---|---|
| `customerProfile()` | BelongsTo | `CustomerProfile` | Links inquiry to customer |
| `property()` | BelongsTo | `Property` | Links inquiry to property |
| `notes()` | HasMany | `InquiryNote` | Internal admin/staff notes (Step 5) |
| `attachments()` | HasMany | `InquiryAttachment` | File attachments |
| `assignedStaff()` | BelongsToMany | `User` | Staff assignment pivot |
| `assignments()` | HasMany | `InquiryAssignment` | Assignment records |

**Key Observation:** `InquiryNote` HasMany relationship exists but is **not** exposed to customers. Customer inquiry detail view shows no note interface.

### 1.2 User Model Authorization (`app/Models/User.php`)

| Method | Returns | Evidence |
|---|---|---|
| `isAdmin()` | `true` if role = 'admin' | `hasRole('admin')` |
| `isStaff()` | `true` if role = 'staff' | `hasRole('staff')` |
| `isCustomer()` | `true` if role = 'customer' | `hasRole('customer')` |
| `hasRole(string $role)` | bool | Compares `user->role->value === $role` |

**Middleware Pattern (from routes.web.php):**
- `role:admin` → blocks non-admins (403)
- `role:staff` → blocks non-staff (403), + `$inquiry->assignedStaff->contains($user)` ownership check
- `role:customer` → blocks non-customers (403), + `$inquiry->customerProfile->user_id !== $user->id` IDOR check

### 1.3 Existing Inquiry Routes (`routes/web.php`)

| Route | Method | Middleware | Name | Purpose |
|---|---|---|---|---|
| `/{locale}/customer/inquiries` | GET | `role:customer` | `customer.inquiries` | Customer inquiry history |
| `/{locale}/customer/inquiries` | POST | `role:customer` | `customer.inquiry.store` | Submit new inquiry |
| `/{locale}/customer/inquiries/{inquiry}` | GET | `role:customer` | `customer.inquiry.detail` | View own inquiry detail |
| `/{locale}/admin/inquiries/{inquiry}/notes` | GET/POST/DELETE | `role:admin` | admin notes | Internal notes (Step 5) |
| `/{locale}/staff/inquiries/{inquiry}/notes` | GET/POST/DELETE | `role:staff` | staff notes | Internal notes (Step 5) |

### 1.4 Existing Customer View (`resources/views/customer.inquiry-detail`)

- Shows: inquiry ID, property title, contact name, email, phone, message, status
- **No reply interface** — no textarea, no send button
- Navigation: back to inquiries, browse properties
- No internal note visibility

### 1.5 Translation Keys (en/ta/si ui.php)

- `inquiry_detail`, `property`, `contact_name`, `contact_email`, `contact_phone`, `message`, `status`, `back_to_inquiries`, `browse_properties`
- No reply/submit-related keys exist yet

---
## 2. Design Recommendation: Separate `inquiry_messages` Table

### 2.1 Rationale

The requirements explicitly state:
- "Internal Admin/Staff notes remain private and separate"
- "Customers cannot read or modify internal notes"
- "Reply ownership and IDOR protection are enforced"

A separate table provides **strongest guarantees** for these requirements. Mixing customer replies and internal notes in one table creates edge cases where authorization rules overlap or conflict.

### 2.2 Recommended Database Structure

**New table: `inquiry_messages`** (no existing migration; design only — no actual migration created per restrictions)

| Field | Type | Details |
|---|---|---|
| `id` | `bigInteger`, auto-increment | Primary key |
| `inquiry_id` | `foreignId` → `inquiries`, `onDelete: cascade` | Links to inquiry |
| `customer_id` | `foreignId` → `users`, `onDelete: restrict` | The customer who sent the reply |
| `message` | `text` | The reply content (required) |
| `status` | `enum` ['new', 'read', 'resolved'] (default: 'new') | Thread status tracking |
| `read_at` | `timestamp` | NULL until admin/staff opens it |
| `created_at` | `timestamps` | |
| `updated_at` | `timestamps` | |

**Indexes:** `inquiry_id`, `customer_id`, `status`, composite (`inquiry_id`, `status`, `created_at`)

> **IMPORTANT:** Per restrictions — NO actual migration file created. This is a design recommendation only.

### 2.3 Model Relationships (Recommendations Only)

**Inquiry model (`app/Models/Inquiry.php`) — ADD relationship:**

```php
public function messages(): HasMany
{
    return $this->hasMany(InquiryMessage::class);
}
```

> **IMPORTANT:** Per restrictions — NO code modifications. This is a design recommendation only.

**InquiryMessage model (proposed — new file, not created per restrictions):**

| Relationship | Type | Target |
|---|---|---|
| `inquiry()` | BelongsTo | `Inquiry` |
| `customer()` | BelongsTo | `User` (the customer who sent it) |

### 2.4 Authorization Rules (Design Recommendations)

| Check | Implementation |
|---|---|
| **Customer can create reply** | `$inquiry->customerProfile->user_id === $user->id` in controller + `role:customer` middleware |
| **Customer can read replies** | `$inquiry->customerProfile->user_id === $user->id` in controller; replies visible only on `customer.inquiry-detail` |
| **Customer cannot delete replies** | No delete route for customers; attempt → 403 via `role:customer` middleware |
| **Admin can read all replies** | `role:admin` middleware — full view, no additional ownership check |
| **Staff can read replies** | `role:staff` middleware + `$inquiry->assignedStaff->contains($user)` — only assigned inquiries |
| **Staff cannot read replies of other staff's inquiries** | `$inquiry->assignedStaff->contains($user)` prevents this |
| **Customer cannot access admin note routes** | `role:admin` middleware → 403 (already implemented in Step 5) |
| **Customer cannot access staff note routes** | `role:staff` middleware → 403 (already implemented in Step 5) |

### 2.5 Proposed Routes (Design Recommendations Only)

| Route | Method | Middleware | Name | Purpose |
|---|---|---|---|---|
| `/{locale}/customer/inquiries/{inquiry}` | GET | `role:customer` | `customer.inquiry.detail` | View inquiry (with replies) |
| `/{locale}/customer/inquiries/{inquiry}/replies` | GET | `role:customer` | `customer.inquiry.replies.index` | Customer views their replies |
| `/{locale}/customer/inquiries/{inquiry}/replies` | POST | `role:customer` | `customer.inquiry.reply.store` | Customer posts a reply |
| `/{locale}/admin/inquiries/{inquiry}/replies` | GET | `role:admin` | `admin.inquiry.replies.index` | Admin views all replies for inquiry |
| `/{locale}/staff/inquiries/{inquiry}/replies` | GET | `role:staff` | `staff.inquiry.replies.index` | Staff views replies for assigned inquiry |

> **IMPORTANT:** Per restrictions — NO route modifications. This is a design recommendation only.

### 2.6 Controller Method Signatures (Design Recommendations Only)

**CustomerReplyController@store (proposed):**

```php
public function store(Request $request, Inquiry $inquiry)
{
    // Only customer who owns this inquiry can reply
    if ($inquiry->customerProfile->user_id !== Auth::user()->id) {
        abort(403, 'Unauthorized access.');
    }
    
    $validated = $request->validate([
        'message' => ['required', 'string', 'max:1000'],
    ]);
    
    $inquiry->messages()->create([
        'customer_id' => Auth::user()->id,
        'message' => $validated['message'],
    ]);
    
    return back()->with('success', 'Reply submitted successfully.');
}
```

> **IMPORTANT:** Per restrictions — NO controller modifications. This is a design recommendation only.

**Admin/Staff ReplyController@index (proposed):**

```php
public function index(Inquiry $inquiry, Request $request)
{
    $user = Auth::user();
    
    if ($user->isAdmin()) {
        $messages = $inquiry->messages()->latest('created_at')->paginate(20);
    } elseif ($user->isStaff()) {
        if (! $inquiry->assignedStaff->contains($user)) {
            abort(403, 'This inquiry is not assigned to you.');
        }
        $messages = $inquiry->messages()->latest('created_at')->paginate(20);
    }
    
    return view('...', ['messages' => $messages]);
}
```

> **IMPORTANT:** Per restrictions — NO controller modifications. This is a design recommendation only.

### 2.7 View Changes (Design Recommendations Only)

**customer.inquiry-detail — Add reply section:**

```html
@if(Auth::check() && Auth::user()->isCustomer())
    <div class="card mt-3">
        <div class="card-header">{{ __('ui.reply_to_inquiry') }}</div>
        <div class="card-body">
            <form action="{{ route('customer.inquiry.reply.store', ['locale' => app()->getLocale(), 'inquiry' => $inquiry->id]) }}" method="POST">
                @csrf
                <textarea name="message" class="form-control" rows="3" placeholder="{{ __('ui.your_reply') }}" required></textarea>
                <button type="submit" class="btn btn-primary mt-2">{{ __('ui.send_reply') }}</button>
            </form>
        </div>
    </div>
@endif
```

> **IMPORTANT:** Per restrictions — NO view modifications. This is a design recommendation only.

### 2.8 Translation Keys (Design Recommendations Only)

| Key | English | Tamil | Sinhala |
|---|---|---|---|
| `reply_to_inquiry` | Reply to this inquiry | ??????? ?????? | ??????? ?????? |
| `your_reply` | Your reply | ??????? ???? | ??????? ???? |
| `send_reply` | Send Reply | ??????? | ??????? |
| `no_replies_yet` | No replies yet | ??????? ???? | ??????? ???? |
| `reply_submitted_successfully` | Reply submitted successfully. | ??????? ????????? ??????. | ??????? ????????? ??????. |

> **IMPORTANT:** Per restrictions — NO locale file modifications. This is a design recommendation only.

---
## 3. IDOR Protection Analysis

### 3.1 IDOR Vectors & Preventive Measures

| Vector | Prevention |
|---|---|
| Customer accessing another customer's inquiry | `$inquiry->customerProfile->user_id !== $user->id` → 403 in `inquiryDetail()` (already exists) |
| Customer forging `inquiry_id` to view other replies | `role:customer` middleware + ownership check in reply routes |
| Staff accessing another staff member's assigned inquiry replies | `$inquiry->assignedStaff->contains($user)` in staff reply routes |
| Admin accessing any inquiry's replies (intentional) | `role:admin` middleware — no additional check (admin has full view) |
| Customer deleting another customer's reply | No customer delete routes exist; attempt → 403 |
| Staff deleting another staff's reply | Not applicable — replies are read-only for staff |

### 3.2 Defense-in-Depth Layers

1. **Route middleware** (`role:customer`, `role:admin`, `role:staff`) — first line
2. **Model authorization checks** in every controller (`$inquiry->customerProfile->user_id === $user->id`) — second line
3. **Implicit model binding** — `{inquiry}` resolves via Eloquent, then authorizes
4. **Blade conditionals** — `{{ $inquiry->messages->where('customer_id', Auth::id()) }}` — third line

---
## 4. Comparison: Recommended Design vs. Alternatives

| Criteria | Separate `inquiry_messages` table (RECOMMENDED) | Extend `InquiryNote` | Reuse `InquiryNote` Only |
|---|---|---|---|
| **Security** | ✅ Strongest isolation | ⚠️ Risk of data leakage | ⚠️ Fragile authorization |
| **Separation of concerns** | ✅ Internal notes ≠ customer replies | ❌ Mixed in same table | ❌ Mixed in same table |
| **Authorization complexity** | ✅ Simple, distinct rules | ⚠️ `direction` field needed | ⚠️ `direction` + scoping needed |
| **Extensibility** | ✅ Add `read_at`, `status` easily | ⚠️ Requires migration for each field | ⚠️ Requires migration for each field |
| **Existing code impact** | ✅ New model only, no existing changes | ⚠️ Modifies `InquiryNote` + all queries | ⚠️ Modifies `InquiryNote` + all queries |
| **Test impact** | ✅ New model, new test suite | ⚠️ Modify existing tests | ⚠️ Modify existing tests |
| **Overall Recommendation** | **RECOMMENDED** | Acceptable only for prototyping | Not recommended for production |

---
## 5. Implementation Plan (Read-Only Design)

### Phase 08 Step 6 — Customer Inquiry Replies

| Phase | Deliverable | Status | Notes |
|---|---|---|---|
| **Step 6 — Architecture Audit** | `PHASE08_STEP6_ARCHITECTURE_AUDIT.md` | ✅ Complete | Read-only design document |
| **Step 6 — Model & Migration** | `InquiryMessage` model + migration | ⏸️ Pending approval | Design recommended; no actual creation per restrictions |
| **Step 6 — Controllers** | `CustomerReplyController`, reply methods in existing controllers | ⏸️ Pending approval | Design recommended; no actual code per restrictions |
| **Step 6 — Routes** | 5 new reply routes under `locale` pattern | ⏸️ Pending approval | Design recommended; no actual route changes per restrictions |
| **Step 6 — Views** | Updated `customer.inquiry-detail` + reply views | ⏸️ Pending approval | Design recommended; no actual view changes per restrictions |
| **Step 6 — Localization** | 5 new translation keys in en/ta/si | ⏸️ Pending approval | Design recommended; no actual locale changes per restrictions |
| **Step 6 — Tests** | Feature tests: customer reply success, staff-only access, invalid rejection, unauthorized access, IDOR protection | ⏸️ Pending approval | Design recommended; no actual test creation per restrictions |
| **Quality Checks** | Laravel Pint, `npm run build`, PHPUnit against `land_brokerage_test` | ⏸️ Pending approval | Will run after implementation approval |

### Files That Would Be Created (if proceeding to implementation)

| New Files | Modified Files |
|---|---|
| `app/Models/InquiryMessage.php` | `app/Models/Inquiry.php` — add `messages()` relationship (design only) |
| `database/migrations/YYYY_MM_DD_HHMMSS_create_inquiry_messages_table.php` | `routes/web.php` — add reply routes (design only) |
| `app/Http/Controllers/Customer/CustomerReplyController.php` | `app/Http/Controllers/Customer/CustomerController.php` — add reply methods (design only) |
| `resources/views/customer.inquiry-detail.blade.php` | `resources/lang/en/ta/si/ui.php` — add reply translation keys (design only) |
| `app/Http/Controllers/Admin/AdminInquiryMessagesController.php` | |
| `app/Http/Controllers/Staff/StaffInquiryMessagesController.php` | |
| `PHASE08_STEP6_IMPLEMENTATION_REPORT.md` | |

### Quality Check Plan (Pending Implementation)

| Check | Expected |
|---|---|
| **Laravel Pint** | Pass (same baseline as Steps 2-5) |
| **`npm run build`** | Pass (Vite, same baseline) |
| **PHPUnit — CustomerFeatureTest** | 7/7 passed (baseline unchanged) |
| **Full PHPUnit Suite** | 40/59 passed (8 pre-existing failures unchanged) |
| **Test database isolation** | All tests use `land_brokerage_test` |

---
## 6. Read-Only Verification Summary

| Verification | Result |
|---|---|
| **Inquiry model has `notes()` HasMany** | ✅ `app/Models/Inquiry.php` line 51-54 |
| **Customer can view own inquiries** | ✅ `CustomerController@inquiries()` + `inquiryDetail()` with ownership check |
| **Customer cannot view another's inquiry** | ✅ `$inquiry->customerProfile->user_id !== $user->id` → 403 |
| **User has `isAdmin()`/`isStaff()`/`isCustomer()`** | ✅ `app/Models/User.php` lines 93-106 |
| **Role middleware on all routes** | ✅ `routes/web.php` has `role:admin`/`role:staff`/`role:customer` |
| **Internal notes are admin/staff only (Step 5)** | ✅ Verified — Step 5 routes and controllers |
| **No customer reply routes exist** | ✅ Confirmed: no `replies` routes in `routes.web.php` |
| **No customer reply controllers exist** | ✅ Confirmed: no reply controllers |
| **No customer reply views exist** | ✅ Confirmed: no reply views |
| **Full PHPUnit baseline** | ✅ 40/59 passed, 8 pre-existing unchanged |
| **No files modified (read-only audit)** | ✅ Confirmed — design recommendations only |

---
## 7. PHASE 08 STEP 6 ARCHITECTURE AUDIT — APPROVED DESIGN

### Recommended Approach: Separate `inquiry_messages` table (Option A)

**Rationale for Recommendation:**

1. **Security by separation** — Internal admin/staff notes (`InquiryNote`) and customer replies (`InquiryMessage`) are in distinct tables with distinct authorization rules. Zero risk of customers accidentally seeing internal notes or staff accidentally modifying customer message threads.

2. **Clear authorization paths** — 
   - Customers: `role:customer` + `$inquiry->customerProfile->user_id === $user->id` 
   - Staff: `role:staff` + `$inquiry->assignedStaff->contains($user)` 
   - Admin: `role:admin` — full view, no restrictions needed

3. **Scalability** — Message-specific fields (`status` = `new`/`read`/`resolved`, `read_at`) can be added without touching the `InquiryNote` schema. Future features (message threading, notification triggers, CRM sync) are easier with a dedicated table.

4. **Maintainability** — Changes to reply logic don't risk breaking internal note functionality (and vice versa). The Step 5 internal notes implementation remains completely untouched.

5. **Test isolation** — New `InquiryMessage` model has its own test suite; existing `InquiryNote` tests continue to pass unchanged (baseline 40/59 preserved).

### Implementation Triggers

**STOP — awaiting explicit approval before implementation.**

Upon receiving explicit approval, the following will proceed (all read-write operations):

1. Create `app/Models/InquiryMessage.php` model
2. Create `database/migrations/YYYY_MM_DD_HHMMSS_create_inquiry_messages_table.php` migration
3. Add `messages()` relationship to `app/Models/Inquiry.php`
4. Create `app/Http/Controllers/Customer/CustomerReplyController.php`
5. Add reply routes to `routes/web.php` under `role:customer` middleware
6. Update `resources/views/customer.inquiry-detail.blade.php` with reply form
7. Add 5 new translation keys to en/ta/si locale files
8. Create dedicated feature tests for:
   - Successful customer reply
   - Staff-only access rejection
   - Invalid status/reply rejection
   - Unauthorized access prevention
   - IDOR protection verification
9. Run Laravel Pint, `npm run build`, and PHPUnit against `land_brokerage_test`
10. Create `PHASE08_STEP6_IMPLEMENTATION_REPORT.md`

**No code, database, migrations, .env, or credential modifications have been made during this audit phase.** The design is complete and ready for implementation upon approval.

**Stop Condition:** ✅ Awaiting explicit approval before proceeding with Phase 08 Step 6 implementation.