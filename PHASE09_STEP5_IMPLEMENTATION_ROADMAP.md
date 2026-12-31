# PHASE 09 — STEP 5: IMPLEMENTATION ROADMAP

**Roadmap Date:** Tue Dec 29 2026
**Phase:** 09 Step 5 — Customer Buy/Sell Requests and Admin/Staff Management
**Companion Audit:** `PHASE09_STEP5_ARCHITECTURE_AUDIT.md`
**Status:** Proposed — awaiting explicit user approval (including schema decision)

---

## 1. Schema Decision Gate (REQUIRED BEFORE IMPLEMENTATION)

Because neither `buy_requests` nor `sell_requests` currently has staff assignment or internal notes storage, choose **one** option before implementation begins:

### Option A — Recommended: Single Minimal Forward Migration (Full Step 5 Scope)
Add one approved forward migration (e.g., `2026_12_30_000001_add_assignment_and_notes_to_buy_and_sell_requests.php`) that **only adds nullable columns** (zero destructive changes, fully reversible):

- On `buy_requests`:
  - `assigned_staff_id` — `foreignId()->nullable()->constrained('users')->nullOnDelete()` (indexed with `status`)
  - `internal_notes` — `text()->nullable()` (internal admin/staff audit & status notes, never exposed to customers)
- On `sell_requests`:
  - `assigned_staff_id` — `foreignId()->nullable()->constrained('users')->nullOnDelete()` (indexed with `status`)
  - `internal_notes` — `text()->nullable()` (internal admin/staff audit & status notes, never exposed to customers)

**Why Option A is recommended:**
- Matches the proven `site_visits.assigned_staff_id` pattern from Steps 2–4 (minimal schema surface, simple atomic `lockForUpdate()` ownership checks, no extra join tables).
- Keeps `sell_requests.verified_by` cleanly reserved for verification identity.
- Keeps customer-submitted `additional_requirements` and `description` strictly separate from internal staff/admin notes (prevents leaking internal notes to customers).

### Option B — Assignment History Pivot Tables (Heavier, Matches `inquiry_assignments`)
Create `buy_request_assignments` and `sell_request_assignments` (+ optional note tables). More normalized with full assignment history, but adds 2–4 new tables and significantly more code/tests.

### Option C — Zero Schema Changes (Reduced Scope Only)
Implement **only**:
- Customer Buy Request submission, list, detail, and close/withdraw (where permitted).
- Customer Sell Request submission, list, detail, and close/withdraw (where permitted).
- Admin listing, filtering, viewing, status transitions, and Sell Request verification (`verified_by`, `verification_status`).
- **Defer** Admin staff assignment, Staff assigned-request management, and internal admin/staff notes until a migration is approved.

> **Recommendation:** Approve **Option A** (adding nullable `assigned_staff_id` + `internal_notes` on both tables) so the complete requested Step 5 scope can be delivered cleanly and safely.

---

## 2. Status & Verification Transition Workflows (Single Source of Truth)

### 2.1 `RequestStatus` (`app/Enums/RequestStatus.php`)
Add `allowedTransitions()`, `canTransitionTo(self $target)`, and `isTerminal()`:

| Current Status | Allowed Target Statuses | Terminal? |
| --- | --- | --- |
| `new` | `reviewing`, `matched`, `closed`, `rejected` | No |
| `reviewing` | `matched`, `closed`, `rejected` | No |
| `matched` | `closed`, `rejected` | No |
| `closed` | *(none)* | Yes |
| `rejected` | *(none)* | Yes |

- **Customer cancellation / closing:** If permitted, customers may only transition their own `new` request to `closed` (preserving record history, never deleting).
- **Staff allowed targets (assigned requests only):** Recommend `new` → `reviewing`, `reviewing` → `matched` or `closed` (cannot `reject` or reassign `assigned_staff_id`, and cannot change `sell_requests.verification_status` unless explicitly approved). Confirm exact staff transition limits during approval!
- **Admin allowed targets:** Full `RequestStatus::allowedTransitions()` graph plus `VerificationStatus` management on `sell_requests`.

### 2.2 `VerificationStatus` (`app/Enums/VerificationStatus.php`) — `sell_requests` Only
Add `allowedTransitions()`, `canTransitionTo(self $target)`, and `isTerminal()`:

| Current Status | Allowed Target Statuses | Terminal? |
| --- | --- | --- |
| `pending` | `verified`, `rejected` | No |
| `verified` | *(none)* | Yes |
| `rejected` | *(none)* | Yes |

When an admin sets `verification_status` to `verified` or `rejected` on a `sell_request`, atomically record `verified_by = auth()->id()` inside `DB::transaction()` + `lockForUpdate()`.

---

## 3. Proposed Routes (`routes/web.php`)

All routes inside existing `Route::middleware('locale')` with `->where('locale', $localePattern)` and `->whereNumber(...)` bindings:

### 3.1 Customer Routes (`role:customer`)
| Method | URI | Name | Controller Action |
| --- | --- | --- | --- |
| `GET` | `/{locale}/customer/buy-requests` | `customer.buy.requests.index` | `CustomerBuyRequestsController@index` |
| `POST` | `/{locale}/customer/buy-requests` | `customer.buy.request.store` | `CustomerBuyRequestsController@store` |
| `GET` | `/{locale}/customer/buy-requests/{buyRequest}` | `customer.buy.request.show` | `CustomerBuyRequestsController@show` |
| `PATCH` | `/{locale}/customer/buy-requests/{buyRequest}/close` | `customer.buy.request.close` | `CustomerBuyRequestsController@close` |
| `GET` | `/{locale}/customer/sell-requests` | `customer.sell.requests.index` | `CustomerSellRequestsController@index` |
| `POST` | `/{locale}/customer/sell-requests` | `customer.sell.request.store` | `CustomerSellRequestsController@store` |
| `GET` | `/{locale}/customer/sell-requests/{sellRequest}` | `customer.sell.request.show` | `CustomerSellRequestsController@show` |
| `PATCH` | `/{locale}/customer/sell-requests/{sellRequest}/close` | `customer.sell.request.close` | `CustomerSellRequestsController@close` |

### 3.2 Admin Routes (`role:admin` + `hasPermission('requests.manage')`)
| Method | URI | Name | Controller Action |
| --- | --- | --- | --- |
| `GET` | `/{locale}/admin/buy-requests` | `admin.buy.requests.index` | `AdminBuyRequestsController@index` |
| `GET` | `/{locale}/admin/buy-requests/{buyRequest}` | `admin.buy.request.show` | `AdminBuyRequestsController@show` |
| `PATCH` | `/{locale}/admin/buy-requests/{buyRequest}/status` | `admin.buy.request.status` | `AdminBuyRequestsController@updateStatus` |
| `PATCH` | `/{locale}/admin/buy-requests/{buyRequest}/assign` | `admin.buy.request.assign` | `AdminBuyRequestsController@assign` *(requires Option A/B)* |
| `GET` | `/{locale}/admin/sell-requests` | `admin.sell.requests.index` | `AdminSellRequestsController@index` |
| `GET` | `/{locale}/admin/sell-requests/{sellRequest}` | `admin.sell.request.show` | `AdminSellRequestsController@show` |
| `PATCH` | `/{locale}/admin/sell-requests/{sellRequest}/status` | `admin.sell.request.status` | `AdminSellRequestsController@updateStatus` |
| `PATCH` | `/{locale}/admin/sell-requests/{sellRequest}/verify` | `admin.sell.request.verify` | `AdminSellRequestsController@verify` |
| `PATCH` | `/{locale}/admin/sell-requests/{sellRequest}/assign` | `admin.sell.request.assign` | `AdminSellRequestsController@assign` *(requires Option A/B)* |

### 3.3 Staff Routes (`role:staff` + `hasPermission('requests.manage')`) *(requires Option A/B)*
| Method | URI | Name | Controller Action |
| --- | --- | --- | --- |
| `GET` | `/{locale}/staff/buy-requests` | `staff.buy.requests.index` | `StaffBuyRequestsController@index` |
| `GET` | `/{locale}/staff/buy-requests/{buyRequest}` | `staff.buy.request.show` | `StaffBuyRequestsController@show` |
| `PATCH` | `/{locale}/staff/buy-requests/{buyRequest}/status` | `staff.buy.request.status` | `StaffBuyRequestsController@updateStatus` |
| `POST` | `/{locale}/staff/buy-requests/{buyRequest}/notes` | `staff.buy.request.notes.store` | `StaffBuyRequestsController@storeNote` |
| `GET` | `/{locale}/staff/sell-requests` | `staff.sell.requests.index` | `StaffSellRequestsController@index` |
| `GET` | `/{locale}/staff/sell-requests/{sellRequest}` | `staff.sell.request.show` | `StaffSellRequestsController@show` |
| `PATCH` | `/{locale}/staff/sell-requests/{sellRequest}/status` | `staff.sell.request.status` | `StaffSellRequestsController@updateStatus` |
| `POST` | `/{locale}/staff/sell-requests/{sellRequest}/notes` | `staff.sell.request.notes.store` | `StaffSellRequestsController@storeNote` |

---

## 4. Validation, Ownership, and Security Design

### 4.1 Customer Buy Request Validation (`StoreBuyRequestRequest`)
- `authorize()`: authenticated `customer` with existing `CustomerProfile`.
- `preferred_province_id`: nullable, integer, exists in `provinces`.
- `preferred_district_id`: nullable, integer, exists in `districts`.
- `preferred_city_id`: nullable, integer, exists in `cities`.
- `after()` location consistency check: district belongs to province; city belongs to district (and province).
- `property_category_id`: nullable, integer, exists in `property_categories` (active).
- `budget_min`, `budget_max`: nullable, numeric, `min:0`, `max:9999999999999.99`, `budget_max >= budget_min` when both supplied.
- `currency`: required, `in:LKR,USD`.
- `land_size_min`, `land_size_max`: nullable, numeric, `gt:0`, `max:9999999999.9999`, `land_size_max >= land_size_min` when both supplied.
- `measurement_unit`: nullable, `Rule::enum(MeasurementUnit::class)`.
- `purpose`: nullable, string, max 120.
- `additional_requirements`: nullable, string, max 2000.
- **Forced server-side:** `customer_profile_id = $profile->id`, `status = RequestStatus::New`, `assigned_staff_id = null` (never accept from request).

### 4.2 Customer Sell Request Validation (`StoreSellRequestRequest`)
- `authorize()`: authenticated `customer` with existing `CustomerProfile`.
- `owner_name`: required, string, max 160.
- `contact_phone`: required, string, max 32.
- `contact_email`: nullable, email, max 254.
- `city_id`: nullable, integer, exists in `cities`.
- `property_address`: nullable, string, max 1000.
- `land_size`: required, numeric, `gt:0`, `max:9999999999.9999`.
- `measurement_unit`: required, `Rule::enum(MeasurementUnit::class)`.
- `expected_price`: required, numeric, `gt:0`, `max:9999999999999.99`.
- `currency`: required, `in:LKR,USD`.
- `description`: nullable, string, max 2000.
- **Forced server-side:** `customer_profile_id = $profile->id`, `status = RequestStatus::New`, `verification_status = VerificationStatus::Pending`, `verified_by = null`, `assigned_staff_id = null` (never accept from request).

### 4.3 Security Controls
- **Middleware + Defense-in-depth:** `role:customer` / `role:admin` / `role:staff` middleware plus controller/FormRequest role & `hasPermission('requests.manage')` checks (safe regardless of pre-existing `PermissionMiddleware` constructor bug).
- **IDOR protection:**
  - Customer `show`/`close`: `$record->customer_profile_id !== null && (int) $record->customer_profile_id === (int) $profile->id` (`403` otherwise).
  - Staff `index`: `where('assigned_staff_id', $staff->id)`; `show`/`updateStatus`/`storeNote`: explicit `null` + ownership check (`403` otherwise), re-verified under `lockForUpdate()`.
- **Staff assignment validation (Admin only):** `Rule::exists('users', 'id')->where('role', UserRole::Staff->value)->whereNull('deleted_at')`.
- **Internal data isolation:** Customer queries exclude `assigned_staff_id`, `verified_by`, and `internal_notes` via `select()` / `makeHidden()`; customer views never render internal fields.
- **Concurrency & atomicity:** All status transitions, verification actions, assignments, and note appends run inside `DB::transaction()` with `lockForUpdate()`.
- **Output safety:** Blade `{{ }}` escaping for all user-supplied text; `Illuminate\Support\Js::from()` for confirmation dialogs; `@csrf` and `@method('PATCH')` on state-changing forms.

---

## 5. Exact Files to Create / Modify (Pending Approval)

### New Migration (Only if Option A approved)
- `database/migrations/2026_12_30_000001_add_assignment_and_notes_to_buy_and_sell_requests.php`

### Enums & Models (Modify)
- `app/Enums/RequestStatus.php` — add `allowedTransitions()`, `canTransitionTo()`, `isTerminal()`
- `app/Enums/VerificationStatus.php` — add `allowedTransitions()`, `canTransitionTo()`, `isTerminal()`
- `app/Models/BuyRequest.php` — add `MeasurementUnit` cast; (Option A) add `assigned_staff_id`, `internal_notes`, `assignedStaff()`
- `app/Models/SellRequest.php` — add `MeasurementUnit` cast; (Option A) add `assigned_staff_id`, `internal_notes`, `assignedStaff()`
- `app/Models/User.php` — *(Option A only)* add `assignedBuyRequests()`, `assignedSellRequests()`

### Form Requests (Create)
- `app/Http/Requests/Customer/StoreBuyRequestRequest.php`
- `app/Http/Requests/Customer/StoreSellRequestRequest.php`
- `app/Http/Requests/Admin/AdminRequestFilterRequest.php`
- `app/Http/Requests/Staff/StaffRequestFilterRequest.php` *(Option A/B only)*

### Controllers (Create)
- `app/Http/Controllers/Customer/CustomerBuyRequestsController.php`
- `app/Http/Controllers/Customer/CustomerSellRequestsController.php`
- `app/Http/Controllers/Admin/AdminBuyRequestsController.php`
- `app/Http/Controllers/Admin/AdminSellRequestsController.php`
- `app/Http/Controllers/Staff/StaffBuyRequestsController.php` *(Option A/B only)*
- `app/Http/Controllers/Staff/StaffSellRequestsController.php` *(Option A/B only)*

### Routes & Navigation (Modify)
- `routes/web.php` — import new controllers and register Buy/Sell request route groups (do not modify existing Phase 01–09 routes)
- `resources/views/customer/layouts/app.blade.php` — add Buy Requests & Sell Requests nav links
- `resources/views/admin/layouts/app.blade.php` — add Buy Requests & Sell Requests nav links
- `resources/views/staff/layouts/app.blade.php` — add Buy Requests & Sell Requests nav links *(Option A/B only)*

### Responsive Blade Views (Create)
- `resources/views/customer/buy-requests/index.blade.php`
- `resources/views/customer/buy-requests/show.blade.php`
- `resources/views/customer/sell-requests/index.blade.php`
- `resources/views/customer/sell-requests/show.blade.php`
- `resources/views/admin/buy-requests/index.blade.php`
- `resources/views/admin/buy-requests/show.blade.php`
- `resources/views/admin/sell-requests/index.blade.php`
- `resources/views/admin/sell-requests/show.blade.php`
- `resources/views/staff/buy-requests/index.blade.php` *(Option A/B only)*
- `resources/views/staff/buy-requests/show.blade.php` *(Option A/B only)*
- `resources/views/staff/sell-requests/index.blade.php` *(Option A/B only)*
- `resources/views/staff/sell-requests/show.blade.php` *(Option A/B only)*

*(Optional, pending explicit approval: integrate Buy/Sell request & site visit counters into `CustomerController@dashboard` / `customer/dashboard.blade.php`, `AdminDashboardController` / `admin/dashboard.blade.php`, and `StaffDashboardController` / `staff/dashboard.blade.php`.)*

### Translations (Modify)
- Active: `resources/lang/en/ui.php`, `resources/lang/ta/ui.php`, `resources/lang/si/ui.php`
- Mirror: `lang/en/ui.php`, `lang/ta/ui.php`, `lang/si/ui.php`

### Automated Feature Tests (Create — targeting `land_brokerage_test` only)
- `tests/Feature/Customer/CustomerBuySellRequestsTest.php`
- `tests/Feature/Admin/AdminBuySellRequestsTest.php`
- `tests/Feature/Staff/StaffBuySellRequestsTest.php` *(Option A/B only)*

---

## 6. Recommended Implementation Order

1. **Confirm schema decision** (Option A / B / C) and exact staff transition rules.
2. *(If Option A/B)* Create & obtain approval to run forward migration on `land_brokerage_test` and dev DB.
3. Update `RequestStatus`, `VerificationStatus`, `BuyRequest`, `SellRequest` (+ `User`).
4. Implement **Customer** Buy & Sell Request FormRequests, Controllers, Routes, Views, Translations, and Tests.
5. Implement **Admin** Buy & Sell Request FilterRequest, Controllers, Routes, Views, Translations, and Tests.
6. *(If Option A/B)* Implement **Staff** Buy & Sell Request FilterRequest, Controllers, Routes, Views, Translations, and Tests.
7. Update layout nav links across portals, verify EN/TA/SI key parity.
8. Run PHPUnit (`land_brokerage_test` with `$env:APP_ENV = 'testing'`), Laravel Pint, and `npm run build`.
9. Produce `PHASE09_STEP5_IMPLEMENTATION_REPORT.md` and stop for review.

---

**STOP — awaiting your explicit approval on the schema option (Option A, B, or C) and staff transition rules before implementing Phase 09 Step 5.**
