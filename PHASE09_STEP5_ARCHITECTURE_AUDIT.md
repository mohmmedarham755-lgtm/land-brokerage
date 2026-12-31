# PHASE 09 — STEP 5: ARCHITECTURE AUDIT (READ-ONLY)

**Audit Date:** Tue Dec 29 2026
**Phase:** 09 Step 5 — Customer Buy/Sell Requests and Admin/Staff Management
**Mode:** READ-ONLY — no application files modified, no migrations created or executed
**Project Path:** `C:\Xampp\htdocs\land-brokerage`

---

## 1. Executive Summary

The database schema and Eloquent models for `buy_requests` and `sell_requests` already exist from the initial Phase 01–04 schema migration, along with `RequestStatus`, `VerificationStatus`, and `MeasurementUnit` enums, location/category models, and the `requests.manage` permission seeded for both `admin` and `staff`.

**However, a critical schema gap blocks part of the requested Step 5 scope:**

> **Neither `buy_requests` nor `sell_requests` has an `assigned_staff_id` column or an assignment pivot table, and neither has an admin/staff notes column or notes table.**

- Customer Buy/Sell Request submission & history, Admin listing/filtering/viewing/status updates, and Sell Request verification (`verified_by`, `verification_status`) **can** be built on the existing schema.
- **Admin staff assignment** and **Staff assigned-request listing/viewing/status updates** **cannot** be safely implemented without an approved forward migration. Repurposing `sell_requests.verified_by` as staff assignment would corrupt verification audit semantics and leave `buy_requests` completely unassignable.

---

## 2. Existing Database Schema Audit

Source: `database/migrations/2026_12_23_061105_create_inquiry_request_and_visit_tables.php` (verified no later migration alters either table).

### 2.1 `buy_requests` (lines 71–93)

| Column | Type | Nullable | Default / FK / Index |
| --- | --- | --- | --- |
| `id` | bigint PK | No | Auto-increment |
| `customer_profile_id` | FK → `customer_profiles.id` | **No** | `restrictOnDelete` |
| `preferred_province_id` | FK → `provinces.id` | Yes | `restrictOnDelete` |
| `preferred_district_id` | FK → `districts.id` | Yes | `restrictOnDelete` |
| `preferred_city_id` | FK → `cities.id` | Yes | `restrictOnDelete` |
| `property_category_id` | FK → `property_categories.id` | Yes | `restrictOnDelete` |
| `budget_min` | `decimal(15, 2)` | Yes | Indexed with `budget_max` |
| `budget_max` | `decimal(15, 2)` | Yes | Indexed with `budget_min` |
| `currency` | `char(3)` | No | `'LKR'` |
| `land_size_min` | `decimal(14, 4)` | Yes | — |
| `land_size_max` | `decimal(14, 4)` | Yes | — |
| `measurement_unit` | `string(24)` | Yes | — |
| `purpose` | `string(120)` | Yes | — |
| `additional_requirements` | `longText` | Yes | Customer-submitted requirements |
| `status` | `string(20)` | No | `'new'` (cast to `RequestStatus`) |
| `created_at` / `updated_at` | timestamps | Yes | — |
| `deleted_at` | softDeletes | Yes | — |

**Indexes:** `(customer_profile_id, status)`, `(preferred_province_id, preferred_district_id)`, `(budget_min, budget_max)`.
**Missing for Step 5:** No `assigned_staff_id`, no `notes` / `admin_notes` / `staff_notes`, no `reviewed_by`, no assignment or note child tables.

### 2.2 `sell_requests` (lines 95–116)

| Column | Type | Nullable | Default / FK / Index |
| --- | --- | --- | --- |
| `id` | bigint PK | No | Auto-increment |
| `customer_profile_id` | FK → `customer_profiles.id` | Yes | `restrictOnDelete` |
| `owner_name` | `string(160)` | **No** | — |
| `contact_phone` | `string(32)` | **No** | — |
| `contact_email` | `string(254)` | Yes | — |
| `city_id` | FK → `cities.id` | Yes | `restrictOnDelete` (province/district derived via `city->district->province`) |
| `property_address` | `text` | Yes | — |
| `land_size` | `decimal(14, 4)` | **No** | — |
| `measurement_unit` | `string(24)` | **No** | — |
| `expected_price` | `decimal(15, 2)` | **No** | — |
| `currency` | `char(3)` | No | `'LKR'` |
| `description` | `longText` | Yes | Customer-submitted description |
| `verification_status` | `string(20)` | No | `'pending'` (cast to `VerificationStatus`) |
| `status` | `string(20)` | No | `'new'` (cast to `RequestStatus`) |
| `verified_by` | FK → `users.id` | Yes | `nullOnDelete` (verifier audit only) |
| `created_at` / `updated_at` | timestamps | Yes | — |
| `deleted_at` | softDeletes | Yes | — |

**Indexes:** `(city_id, status)`, `(verification_status, created_at)`.
**Missing for Step 5:** No `assigned_staff_id`, no `notes` / `admin_notes` / `staff_notes`, no `property_category_id`, no assignment or note child tables. Note that `customer_profile_id` is nullable (supports non-registered seller submissions in future, though customer portal submissions must always force the authenticated customer's profile ID).

### 2.3 Reference Migrations Present
All 11 migrations exist under `database/migrations/`:
- `2026_12_23_061102_create_identity_and_location_tables.php` (`provinces`, `districts`, `cities`, `roles`, `permissions`, etc.)
- `2026_12_23_061104_create_property_and_customer_tables.php` (`properties`, `property_categories`, `customer_profiles`, etc.)
- `2026_12_23_061105_create_inquiry_request_and_visit_tables.php` (`inquiries`, `inquiry_notes`, `inquiry_attachments`, `inquiry_assignments`, `buy_requests`, `sell_requests`, `site_visits`)
- `2026_12_29_080000_create_inquiry_messages_table.php`

No migrations reference `buy_request_assignments`, `sell_request_assignments`, `buy_request_notes`, `sell_request_notes`, or `assigned_staff_id` on either request table.

---

## 3. Existing Models, Enums, and Relationships

| Artifact | Path | Current State | Gaps / Notes |
| --- | --- | --- | --- |
| `BuyRequest` | `app/Models/BuyRequest.php` | `SoftDeletes`, `#[Fillable]`, casts decimals + `status => RequestStatus::class`. Relations: `customerProfile`, `preferredProvince`, `preferredDistrict`, `preferredCity`, `propertyCategory`. | `measurement_unit` is **not** cast to `MeasurementUnit::class`. No `assignedStaff()` relation (no DB column). No `notes()` relation. |
| `SellRequest` | `app/Models/SellRequest.php` | `SoftDeletes`, `#[Fillable]`, casts decimals + `verification_status => VerificationStatus::class` + `status => RequestStatus::class`. Relations: `customerProfile`, `city`, `verifier`. | `measurement_unit` is **not** cast to `MeasurementUnit::class`. No `assignedStaff()` relation (no DB column). No `notes()` relation. |
| `RequestStatus` | `app/Enums/RequestStatus.php` | Cases: `New`, `Reviewing`, `Matched`, `Closed`, `Rejected`. | Missing `allowedTransitions()`, `canTransitionTo()`, `isTerminal()` (unlike `SiteVisitStatus`). |
| `VerificationStatus` | `app/Enums/VerificationStatus.php` | Cases: `Pending`, `Verified`, `Rejected`. | Missing `allowedTransitions()`, `canTransitionTo()`, `isTerminal()`. |
| `MeasurementUnit` | `app/Enums/MeasurementUnit.php` | Cases: `Perches`, `Acres`, `SquareFeet`, `SquareMeters`. | Complete. |
| `CustomerProfile` | `app/Models/CustomerProfile.php` | Has `buyRequests()` and `sellRequests()` `HasMany` relations. | Complete. |
| `Province` / `District` / `City` / `PropertyCategory` | `app/Models/*.php` | Inverse `buyRequests()` (and `City::sellRequests()`) exist with explicit FKs where needed (`preferred_province_id`, `preferred_district_id`, `preferred_city_id`). | Complete. |
| `User` | `app/Models/User.php` | Has `verifiedSellRequests()` (`verified_by`). | No `assignedBuyRequests()` / `assignedSellRequests()` (no DB column). |

---

## 4. Existing Routes, Controllers, Layouts, and Views

### 4.1 Routes (`routes/web.php`)
- **Zero** Buy Request or Sell Request routes exist for Customer, Admin, or Staff.
- **Locale pattern:** All portal routes live inside `Route::middleware('locale')` with `->where('locale', $localePattern)` (`en|ta|si`).
- **Pre-existing missing `use` imports** in `routes/web.php` for older controllers (`CustomerController`, `CustomerReplyController`, `AdminInquiryMessagesController`, `StaffInquiryMessagesController`, `AdminInquiryNotesController`, `StaffInquiryNotesController`). Do not silently alter unrelated routes without scope approval.

### 4.2 Customer Portal
- **Controllers:** `CustomerController.php` (dashboard, profile, properties, favorites, inquiries), `CustomerSiteVisitsController.php` (Step 2 — clean reference pattern), `CustomerReplyController.php`, `CustomerInquiryAttachmentsController.php`. No Buy/Sell Request controller exists.
- **Layout:** `resources/views/customer/layouts/app.blade.php` — updated in Step 2; clean, responsive Bootstrap 5 navbar, EN/TA/SI locale switcher, logout form, established palette (`#123C32`, `#D4B477`, `#F7F7F2`, `#252A28`). Needs nav links for Buy Requests and Sell Requests.
- **Dashboard:** `resources/views/customer/dashboard.blade.php` — has pre-existing syntax error `{{ ui.recent_inquiries }}` on line 58 and references undefined `route('properties.index', ...)` on line 89; does not yet show Buy/Sell Request or Site Visit counts.
- **Legacy layout:** `resources/views/customer/layout.blade.php` also exists alongside `customer/layouts/app.blade.php`.
- **Views missing:** `resources/views/customer/buy-requests/*`, `resources/views/customer/sell-requests/*`.

### 4.3 Admin Portal
- **Controllers:** `AdminDashboardController.php`, `AdminPropertyController`, `AdminInquiryController.php`, `AdminInquiryMessagesController`, `AdminInquiryNotesController`, `AdminInquiryAttachmentsController`, `AdminSiteVisitsController.php` (Step 3 — clean reference pattern). No Buy/Sell Request controller exists.
- **Layout:** `resources/views/admin/layouts/app.blade.php` — updated in Step 3; clean, responsive, palette-consistent, locale switcher, logout. Needs nav links for Buy Requests and Sell Requests.
- **Dashboard:** `resources/views/admin/dashboard.blade.php` — still contains inline DB queries and undefined `property_route()`.
- **Reference pattern:** `AdminInquiryController.php` uses `InquiryAssignment` (pivot table with `assigned_by`, `assigned_at`, `unassigned_at`) for history-preserving assignment; `AdminSiteVisitsController.php` uses direct `assigned_staff_id` FK on `site_visits` with `DB::transaction()` + `lockForUpdate()`.
- **Views missing:** `resources/views/admin/buy-requests/*`, `resources/views/admin/sell-requests/*` (or unified `admin/requests/*`).

### 4.4 Staff Portal
- **Controllers:** `StaffDashboardController.php`, `StaffPropertyController`, `StaffInquiryController.php`, `StaffInquiryMessagesController`, `StaffInquiryNotesController`, `StaffInquiryAttachmentsController`, `StaffSiteVisitsController.php` (Step 4 — clean reference pattern). No Buy/Sell Request controller exists.
- **Layout:** `resources/views/staff/layouts/app.blade.php` — updated in Step 4; clean, responsive, palette-consistent, locale switcher, logout. Needs nav links for Buy Requests and Sell Requests.
- **Dashboard:** `resources/views/staff/dashboard.blade.php` — updated in Step 4; clean, controller-driven.
- **Views missing:** `resources/views/staff/buy-requests/*`, `resources/views/staff/sell-requests/*`.

---

## 5. Authorization, Middleware, and Permissions

| Component | Path | Status | Finding |
| --- | --- | --- | --- |
| `RoleMiddleware` | `app/Http/Middleware/RoleMiddleware.php` | ✅ Working | Fixed in Step 2 (`handle(Request $request, Closure $next, string ...$roles)`). |
| `PermissionMiddleware` | `app/Http/Middleware/PermissionMiddleware.php` | ⚠️ Broken | Still has `__construct($permissions)` constructor injection bug (cannot be resolved by Laravel router). Step 3 & Step 4 bypass it safely via controller/FormRequest `$user->hasPermission(...)` checks. |
| `SetLocale` | `app/Http/Middleware/SetLocale.php` | ✅ Working | Validates `{locale}` against `config('locales.supported')` (`en`, `ta`, `si`); aborts `404` otherwise. |
| `requests.manage` permission | `database/seeders/RolePermissionSeeder.php` | ✅ Seeded | Granted to **both** `admin` and `staff` roles; **not** granted to `customer`. |
| `User::hasPermission()` | `app/Models/User.php` | ✅ Working | Resolves permissions authoritatively from the `role` enum column slug via `Role::where('slug', $roleValue)`. |

---

## 6. Localization Audit (EN / TA / SI)

- **Active lang path:** `resources/lang/{en,ta,si}/ui.php` (Step 2/3/4 confirmed `app()->langPath()` resolves to `resources/lang`).
- **Mirror lang path:** `lang/{en,ta,si}/ui.php` (maintained in sync during Steps 2–4).
- **Existing `buy_request` / `sell_request` / `request_status` / `verification_status` keys:** **0** in both directories.
- **Pre-existing legacy encoding note:** Older entries in `resources/lang/ta/ui.php` contain pre-existing mojibake; new Step 2–4 entries are clean UTF-8. Do not touch unrelated legacy strings.
- **Existing reusable keys:** `ui.unit_perches`, `ui.unit_acres`, `ui.unit_square_feet`, `ui.unit_square_meters`, `ui.province`, `ui.district`, `ui.city`, `ui.category`, `ui.status`, `ui.actions`, `ui.view_details`, `ui.unauthorized_access`, `ui.close`, `ui.logout`, `ui.submitted_at`, `ui.address`, `ui.land_size`, `ui.visit_validation_error_title`.

---

## 7. Testing & Database Isolation Audit

- **`phpunit.xml`:** Forces `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=land_brokerage_test` with `force="true"`. Does **not** set `force="true"` on `APP_ENV=testing` (local OS `APP_ENV=local` overrides it unless invoked with `$env:APP_ENV = 'testing'`).
- **`MySqlDatabaseTestCase` (`tests/Feature/Database/MySqlDatabaseTestCase.php`):** Uses `DatabaseTransactions` and explicitly asserts `mysql`, `land_brokerage_test`, and `not land_brokerage_db`.
- **Existing request test:** `tests/Feature/Database/CustomerRequestsTest.php` — only 1 basic model relationship test (no HTTP, authorization, validation, IDOR, workflow, or localization tests).
- **Reference test suites:** `CustomerSiteVisitsTest.php` (36 tests), `AdminSiteVisitsTest.php` (29 tests), `StaffSiteVisitsTest.php` (33 tests) — established conventions and passing on `land_brokerage_test`.

---

## 8. Potential Conflicts & Risks with Phases 01–08 and Phase 09 Steps 1–4

1. **Roadmap numbering conflict:** `PHASE09_IMPLEMENTATION_ROADMAP.md` previously labeled Buy/Sell requests as "Step 4" and "Step 5" in different headings. Step 4 is now completed as Staff Site Visit Management; Buy/Sell requests is unambiguously **Step 5**.
2. **Schema gap for staff assignment & notes:**
   - **Cannot** assign staff to `buy_requests` or `sell_requests` without a schema change.
   - **Cannot** store admin/staff internal notes separately from customer-submitted `additional_requirements` / `description` without a schema change.
   - Note: `buy_requests.additional_requirements` and `sell_requests.description` are **customer-authored** fields — appending internal staff/admin notes directly into them would leak internal comments to customers and mix user content with audit logs!
3. **Existing `PHASE09_IMPLEMENTATION_ROADMAP.md` security flaw in draft snippet:** Lines 329–330 of the earlier roadmap suggested validating `verification_status` and `status` in `CustomerSellRequestsController@store`. **MUST NOT** accept `status`, `verification_status`, `verified_by`, or `customer_profile_id` from customer input.
4. **Measurement unit consistency:** `BuyRequest` and `SellRequest` store `measurement_unit` as `string(24)` without casting to `MeasurementUnit::class`. Casting or validating via `Rule::enum(MeasurementUnit::class)` keeps it aligned with `Property` and `ui.unit_*` keys.
5. **Pre-existing unrelated defects (do not break or silently expand scope):**
   - `PermissionMiddleware` constructor bug.
   - `routes/web.php` missing `use` imports for legacy controllers.
   - `customer/dashboard.blade.php` line 58 (`{{ ui.recent_inquiries }}`) and line 89 (`route('properties.index')`).
   - `admin/dashboard.blade.php` inline DB queries and `property_route()`.
   - `staff/properties/index.blade.php` / `Staff\PropertyController` missing `{locale}` parameter (8 pre-existing failures in `StaffPropertyTest`).
   - `resources/lang/ta/ui.php.tmp` leftover temp file.
6. **Location hierarchy integrity (Sri Lanka):** `buy_requests` accepts `preferred_province_id`, `preferred_district_id`, and `preferred_city_id` independently in the DB. Validation **must** verify that any supplied district belongs to the supplied province and any supplied city belongs to the supplied district (and province).
7. **Data privacy & IDOR:**
   - `sell_requests.customer_profile_id` is nullable; customer `show`/`cancel` actions must strictly verify `$sellRequest->customer_profile_id !== null && (int) $sellRequest->customer_profile_id === (int) $profile->id`.
   - `buy_requests` and `sell_requests` customer views must never expose internal `assigned_staff_id`, `verified_by` staff details, or internal admin/staff notes (once added).
8. **Currency / numeric bounds:** Validate `currency` in `['LKR', 'USD']` (matching `char(3)`), `budget_max >= budget_min` when both present, `land_size_max >= land_size_min` when both present, and positive decimal bounds matching `decimal(15,2)` / `decimal(14,4)` precision so MySQL never throws out-of-range exceptions.

---

## 9. Summary of Identified Gaps Requiring Decision

| # | Gap | Impact | Requires Approval / Schema Change? |
| --- | --- | --- | --- |
| 1 | No `assigned_staff_id` column or assignment table on `buy_requests` / `sell_requests` | Blocks Admin staff assignment and Staff assigned-request listing/viewing/status updates | **YES — Forward migration required** |
| 2 | No internal notes column/table on `buy_requests` / `sell_requests` | Blocks recording internal admin/staff review & rejection reasons without polluting customer `additional_requirements` / `description` | **YES — Forward migration recommended** |
| 3 | `RequestStatus` & `VerificationStatus` lack transition methods | Needed for race-safe atomic status/verification workflow | No (PHP enum update only) |
| 4 | `BuyRequest` / `SellRequest` lack `MeasurementUnit` cast | Minor consistency gap with `Property` | No (model cast update only) |
| 5 | Zero Buy/Sell request controllers, FormRequests, routes, views, translations, or HTTP tests | Core Step 5 implementation | No |
| 6 | `customer/layouts/app.blade.php`, `admin/layouts/app.blade.php`, `staff/layouts/app.blade.php` lack request nav links | Navigation discoverability | No |
| 7 | `PermissionMiddleware` constructor bug | Cannot use `permission:requests.manage` middleware directly until fixed; controller/FormRequest checks work safely | Optional (recommended to keep controller checks regardless) |

---

**STOP — Read-only audit complete. No files were modified outside this audit report and the accompanying roadmap. Awaiting approval before any schema change or implementation.**
