# PHASE 10 ARCHITECTURE AUDIT

**Project:** Land Brokerage (`C:\Xampp\htdocs\land-brokerage`)
**Phase:** 10 — Finance, Payments & Commissions
**Audit Type:** Read-Only Architecture Audit
**Date:** Wed Dec 30 2026
**Laravel:** 13.48.0 | **PHP:** 8.5.13

---

## Executive Summary

Phase 10 introduces Finance, Payments & Commissions to the land brokerage platform. The foundation already exists: database migrations, Eloquent models, status enums, and the `finances.manage` permission are all in place. However, **zero controllers, routes, views, FormRequests, or tests exist** for finance functionality. This audit documents the existing foundation, identifies gaps, and proposes a phased implementation roadmap.

**Key Finding:** The financial schema (payments, expenses, commissions, website_settings, translations, notifications) is already migrated. The gap is entirely in the application layer — no controllers, routes, or views have been built yet.

---

## 1. Existing Infrastructure (Ready for Reuse)

### 1.1 Database Migrations (Already Created)

| Migration | Tables Created | Status |
|---|---|---|
| `2026_12_23_061106_create_financial_and_settings_tables.php` | `payments`, `expenses`, `commissions`, `notifications`, `notification_preferences`, `website_settings`, `translations` | ✅ Present |

#### `payments` table schema:
- `id` (PK), `customer_profile_id` (FK → customer_profiles, nullable), `property_id` (FK → properties, nullable)
- `reference_number` (string, unique, nullable), `amount` (decimal 15,2), `currency` (char 3, default 'LKR')
- `status` (string 20, default 'pending'), `paid_at` (datetime, nullable)
- `recorded_by` (FK → users, nullable, nullOnDelete), `notes` (text, nullable)
- `timestamps`, indexes on (`customer_profile_id`, `status`) and (`property_id`, `status`)

#### `expenses` table schema:
- `id` (PK), `category` (string 100), `description` (string 255), `amount` (decimal 15,2)
- `currency` (char 3, default 'LKR'), `expense_date` (date), `reference_number` (string, unique, nullable)
- `receipt_path` (string 500, nullable), `recorded_by` (FK → users, nullable, nullOnDelete)
- `timestamps`, indexes on (`category`, `expense_date`) and `recorded_by`

#### `commissions` table schema:
- `id` (PK), `property_id` (FK → properties), `staff_id` (FK → users)
- `rate_percent` (decimal 7,4), `basis_amount` (decimal 15,2), `amount` (decimal 15,2)
- `currency` (char 3, default 'LKR'), `status` (string 20, default 'pending')
- `approved_at` (timestamp, nullable), `paid_at` (timestamp, nullable), `notes` (text, nullable)
- `timestamps`, indexes on (`staff_id`, `status`) and (`property_id`, `status`)

### 1.2 Existing Models

| Model | Path | Key Relationships | Casts |
|---|---|---|---|
| `Payment` | `app/Models/Payment.php` | `customerProfile()`, `property()`, `recorder()` | `amount` decimal, `status` → `PaymentStatus`, `paid_at` datetime |
| `Commission` | `app/Models/Commission.php` | `property()`, `staff()` | `rate_percent` decimal:4, `basis_amount`/`amount` decimal, `status` → `CommissionStatus`, `approved_at`/`paid_at` datetime |
| `Expense` | `app/Models/Expense.php` | `recorder()` | `amount` decimal, `expense_date` date |
| `ActivityLog` | `app/Models/ActivityLog.php` | `user()`, `subject()` (MorphTo) | `properties` array |
| `WebsiteSetting` | `app/Models/WebsiteSetting.php` | `updater()` | `is_public` boolean |

### 1.3 Existing Enums

| Enum | Path | Cases |
|---|---|---|
| `PaymentStatus` | `app/Enums/PaymentStatus.php` | `Pending`, `Paid`, `Reconciled`, `Cancelled` |
| `CommissionStatus` | `app/Enums/CommissionStatus.php` | `Pending`, `Approved`, `Paid`, `Cancelled` |

### 1.4 Existing Model Relationships

**Property:** `payments()` → HasMany(Payment), `commissions()` → HasMany(Commission)

**CustomerProfile:** `payments()` → HasMany(Payment)

**User:** `commissions()` → HasMany(Commission, staff_id), `recordedPayments()` → HasMany(Payment, recorded_by), `recordedExpenses()` → HasMany(Expense, recorded_by), `activityLogs()` → HasMany(ActivityLog)

### 1.5 Existing Permission

| Permission Slug | Name | Assigned Roles |
|---|---|---|
| `finances.manage` | Manage financial records | Admin only (in RolePermissionSeeder) |

### 1.6 Existing Seeder

- `WebsiteSettingSeeder.php` — seeds website settings
- `RolePermissionSeeder.php` — includes `finances.manage` permission, assigns to admin only

---

## 2. Missing Functionality (Gap Analysis)

### 2.1 Controllers (None Exist)

| Needed Controller | Purpose | Portal | Exists? |
|---|---|---|---|
| `CustomerPaymentController` | Payment submission, payment history listing | Customer | ❌ No |
| `AdminFinanceController` | Financial dashboard, transaction management | Admin | ❌ No |
| `AdminPaymentController` | Payment listing, status management, receipt generation | Admin | ❌ No |
| `AdminCommissionController` | Commission listing, approval, payment | Admin | ❌ No |
| `StaffCommissionController` | Commission tracking for assigned staff | Staff | ❌ No |
| `AdminExpenseController` | Expense entry, listing, reporting | Admin | ❌ No |

### 2.2 Routes (None Exist)

| Route Group | Purpose | Middleware | Exists? |
|---|---|---|---|
| `customer/payments` | Submit payment, view payment history | `role:customer` | ❌ No |
| `admin/finance` | Financial dashboard, reports | `role:admin` | ❌ No |
| `admin/payments` | Payment management (list, status, receipts) | `role:admin` | ❌ No |
| `admin/commissions` | Commission management (list, approve, pay) | `role:admin` | ❌ No |
| `staff/commissions` | Commission tracking (assigned only) | `role:staff` | ❌ No |
| `admin/expenses` | Expense management | `role:admin` | ❌ No |

### 2.3 Views (None Exist)

| View | Purpose | Portal | Exists? |
|---|---|---|---|
| `customer/payments/index` | Payment history + submission form | Customer | ❌ No |
| `customer/payments/show` | Payment details | Customer | ❌ No |
| `admin/finance/index` | Financial dashboard | Admin | ❌ No |
| `admin/payments/index` | Payment listing | Admin | ❌ No |
| `admin/payments/show` | Payment details + receipt | Admin | ❌ No |
| `admin/commissions/index` | Commission listing | Admin | ❌ No |
| `staff/commissions/index` | Staff commission tracking | Staff | ❌ No |
| `admin/expenses/index` | Expense listing + entry | Admin | ❌ No |

### 2.4 FormRequests (None Exist)

| FormRequest | Purpose | Exists? |
|---|---|---|
| `StorePaymentRequest` | Customer payment submission validation | ❌ No |
| `UpdatePaymentStatusRequest` | Admin payment status change validation | ❌ No |
| `StoreExpenseRequest` | Admin expense entry validation | ❌ No |
| `UpdateCommissionStatusRequest` | Admin commission approval/payment validation | ❌ No |

### 2.5 Missing Test Coverage

| Area | Tests Needed | Exists? |
|---|---|---|
| Customer payment submission | ✅ Needed | ❌ No |
| Customer payment history | ✅ Needed | ❌ No |
| Admin payment management | ✅ Needed | ❌ No |
| Admin commission approval/payment | ✅ Needed | ❌ No |
| Staff commission tracking + IDOR | ✅ Needed | ❌ No |
| Expense management | ✅ Needed | ❌ No |
| Financial dashboard | ✅ Needed | ❌ No |
| Receipt generation | ✅ Needed | ❌ No |
| Financial security / IDOR | ✅ Needed | ❌ No |

---

## 3. Security & Financial Integrity Requirements

### 3.1 Authorization Matrix

| Action | Customer | Staff | Admin |
|---|---|---|---|
| Submit payment for own property | ✅ (own payments only) | ❌ | ✅ (all payments) |
| View own payment history | ✅ | ❌ | ✅ |
| View payment details (own) | ✅ | ❌ | ✅ |
| View all payments | ❌ | ❌ | ✅ |
| Update payment status | ❌ | ❌ | ✅ |
| Generate/download receipt | ✅ (own) | ❌ | ✅ (all) |
| View own commissions | ❌ | ✅ (assigned staff only) | ✅ (all) |
| Approve commission | ❌ | ❌ | ✅ |
| Pay commission | ❌ | ❌ | ✅ |
| View all commissions | ❌ | ❌ | ✅ |
| Create expense | ❌ | ❌ | ✅ |
| View all expenses | ❌ | ❌ | ✅ |
| View financial dashboard | ❌ | ❌ | ✅ |

### 3.2 IDOR Protection Layers (Per Route)

1. **Route middleware** — `role:customer` / `role:staff` / `role:admin` + `finances.manage` permission
2. **Controller ownership checks** — customer_profile_id must match authenticated customer; staff_id must match authenticated staff
3. **Model binding** — resolve via Eloquent, then authorize
4. **Query filtering** — scoped to owned records in index queries

### 3.3 Financial Integrity Requirements

- **Amount validation** — positive decimal values only, max 15 digits with 2 decimal places
- **Currency** — LKR default; system should support LKR and USD (consistent with existing buy/sell requests)
- **Reference numbers** — unique, auto-generated, immutable after creation
- **Status transitions** — governed by enum transition logic (similar to RequestStatus pattern)
- **Paid amount reconciliation** — `paid_at` timestamp set when status → `paid`; `approved_at` set when commission → `approved`
- **Audit logging** — all financial state changes logged via `ActivityLog` model with `subject` morph relationship
- **Receipt generation** — downloadable receipt for each payment with reference number, amount, date, customer, property
- **No negative balances** — expense amounts must be positive; commission amounts calculated from rate_percent × basis_amount

---

## 4. Reuse Analysis

### 4.1 Ready-to-Reuse Components

| Component | Path | Reuse Value |
|---|---|---|
| `Payment` model | `app/Models/Payment.php` | Fillable, casts, relationships all defined |
| `Commission` model | `app/Models/Commission.php` | Fillable, casts, relationships all defined |
| `Expense` model | `app/Models/Expense.php` | Fillable, casts, recorder relationship |
| `ActivityLog` model | `app/Models/ActivityLog.php` | MorphTo subject, array cast for properties |
| `PaymentStatus` enum | `app/Enums/PaymentStatus.php` | 4 cases defined |
| `CommissionStatus` enum | `app/Enums/CommissionStatus.php` | 4 cases defined |
| `finances.manage` permission | RolePermissionSeeder | Assigned to admin |
| `WebsiteSetting` model | `app/Models/WebsiteSetting.php` | Key/value settings storage |
| `User` model finance relationships | `app/Models/User.php` | `commissions()`, `recordedPayments()`, `recordedExpenses()` |
| `Property` model finance relationships | `app/Models/Property.php` | `payments()`, `commissions()` |
| `CustomerProfile` model finance relationship | `app/Models/CustomerProfile.php` | `payments()` |
| Blade layout system | `resources/views/*/layouts/app.blade.php` | Responsive, palette-consistent |
| Localization system | `lang/{en,ta,si}/ui.php` | 3 locales supported |
| `MySqlDatabaseTestCase` | `tests/Feature\Database/` | DatabaseTransactions, test DB enforcement |

### 4.2 Patterns to Follow (from Phase 09 Step 5)

- FormRequests with `safe()->only()` for whitelisted fields
- `DB::transaction()` + `lockForUpdate()` for state changes
- Role-based middleware (`role:customer`, `role:staff`, `role:admin`)
- Permission checks (`hasPermission('finances.manage')`)
- Internal notes pattern (append-only, timestamped)
- Status transitions via enum `allowedTransitions()` / `canTransitionTo()`
- IDOR protection via ownership verification in controllers
- Translation keys with EN/TA/SI
- Tests extending `MySqlDatabaseTestCase`

---

## 5. Schema Assessment

**No schema changes are required.** The existing migrations cover all Phase 10 needs:

| Table | Purpose | Status |
|---|---|---|
| `payments` | Customer payments for properties | ✅ Present |
| `expenses` | Admin-recorded expenses | ✅ Present |
| `commissions` | Staff commission tracking | ✅ Present |
| `notifications` | System notifications | ✅ Present |
| `notification_preferences` | User notification settings | ✅ Present |
| `website_settings` | System configuration (currency, etc.) | ✅ Present |
| `translations` | Dynamic translations | ✅ Present |

**Recommendation:** Do not create new migrations. Use existing tables only.

---

## 6. Implementation Roadmap

The roadmap is divided into 6 steps. Each step builds on the previous and includes dedicated tests.

### Step 1: Customer Payment Submission & History
- **Controller:** `CustomerPaymentController` (index, store, show)
- **FormRequest:** `StorePaymentRequest`
- **Routes:** `customer/payments` (GET index, POST store), `customer/payments/{payment}` (GET show)
- **Views:** `customer/payments/index.blade.php`, `customer/payments/show.blade.php`
- **Translations:** Payment keys for en/ta/si
- **Tests:** Customer payment submission, history isolation, privileged field rejection

### Step 2: Admin Payment Management
- **Controller:** `AdminPaymentController` (index, show, updateStatus, downloadReceipt)
- **FormRequests:** `UpdatePaymentStatusRequest`
- **Routes:** `admin/payments` (GET index), `admin/payments/{payment}` (GET show, PATCH status), `admin/payments/{payment}/receipt` (GET download)
- **Views:** `admin/payments/index.blade.php`, `admin/payments/show.blade.php`
- **Translations:** Admin payment keys
- **Tests:** Admin payment listing/filtering, status management, receipt generation, IDOR

### Step 3: Commission Management (Admin)
- **Controller:** `AdminCommissionController` (index, show, approve, pay)
- **FormRequest:** `UpdateCommissionStatusRequest`
- **Routes:** `admin/commissions` (GET index), `admin/commissions/{commission}` (GET show, PATCH approve, PATCH pay)
- **Views:** `admin/commissions/index.blade.php`, `admin/commissions/show.blade.php`
- **Translations:** Admin commission keys
- **Tests:** Commission listing, approval workflow, payment recording, status transitions

### Step 4: Staff Commission Tracking
- **Controller:** `StaffCommissionController` (index, show)
- **Routes:** `staff/commissions` (GET index), `staff/commissions/{commission}` (GET show)
- **Views:** `staff/commissions/index.blade.php`, `staff/commissions/show.blade.php`
- **Translations:** Staff commission keys
- **Tests:** Staff assigned-scoping, IDOR protection, permitted actions only

### Step 5: Expense Management & Financial Dashboard
- **Controllers:** `AdminExpenseController` (index, store), `AdminFinanceController` (index dashboard)
- **FormRequest:** `StoreExpenseRequest`
- **Routes:** `admin/expenses` (GET index, POST store), `admin/finance` (GET index dashboard)
- **Views:** `admin/expenses/index.blade.php`, `admin/finance/index.blade.php`
- **Translations:** Expense and dashboard keys
- **Tests:** Expense entry, listing, financial dashboard data accuracy

### Step 6: Receipt Generation & Financial Reporting
- **Controllers:** Extend `AdminPaymentController` (receipt download), `AdminFinanceController` (reports)
- **Views:** Receipt PDF/view, financial report views
- **Translations:** Receipt and report keys
- **Tests:** Receipt generation, report data, PDF download

---

## 7. Files to Create (New Files Only)

### Controllers (6 new)
```
app/Http/Controllers/Customer/CustomerPaymentController.php
app/Http/Controllers/Admin/AdminPaymentController.php
app/Http/Controllers/Admin/AdminCommissionController.php
app/Http/Controllers/Admin/AdminFinanceController.php
app/Http/Controllers/Admin/AdminExpenseController.php
app/Http/Controllers/Staff/StaffCommissionController.php
```

### FormRequests (4 new)
```
app/Http/Requests/Customer/StorePaymentRequest.php
app/Http/Requests/Admin/UpdatePaymentStatusRequest.php
app/Http/Requests/Admin/StoreExpenseRequest.php
app/Http/Requests/Admin/UpdateCommissionStatusRequest.php
```

### Views (12 new)
```
resources/views/customer/payments/index.blade.php
resources/views/customer/payments/show.blade.php
resources/views/admin/payments/index.blade.php
resources/views/admin/payments/show.blade.php
resources/views/admin/commissions/index.blade.php
resources/views/admin/commissions/show.blade.php
resources/views/staff/commissions/index.blade.php
resources/views/staff/commissions/show.blade.php
resources/views/admin/expenses/index.blade.php
resources/views/admin/finance/index.blade.php
resources/views/payments/receipt.blade.php
resources/views/finance/reports.blade.php
```

### Translations (3 locale files updated)
```
lang/en/ui.php — payment/commission/expense/finance keys
lang/ta/ui.php — payment/commission/expense/finance keys
lang/si/ui.php — payment/commission/expense/finance keys
```

### Tests (6 new files)
```
tests/Feature/Customer/CustomerPaymentsTest.php
tests/Feature/Admin/AdminPaymentsTest.php
tests/Feature/Admin/AdminCommissionsTest.php
tests/Feature/Staff/StaffCommissionsTest.php
tests/Feature/Admin/AdminExpensesTest.php
tests/Feature/Admin/AdminFinanceDashboardTest.php
```

---

## 8. Security Checklist

- [ ] All customer payment routes scoped to `customer_profile_id` of authenticated user
- [ ] All admin routes require `hasPermission('finances.manage')`
- [ ] All staff routes scoped to `staff_id` of authenticated user
- [ ] Payment status transitions governed by `PaymentStatus::allowedTransitions()`
- [ ] Commission status transitions governed by `CommissionStatus::allowedTransitions()`
- [ ] All state changes use `DB::transaction()` + `lockForUpdate()`
- [ ] All financial state changes logged via `ActivityLog`
- [ ] Receipt generation includes reference number, amount, date, customer, property
- [ ] No customer-submitted fields trusted for `recorded_by`, `status`, `paid_at`
- [ ] Currency validated against allowed values (LKR, USD)
- [ ] Reference numbers unique and immutable
- [ ] IDOR protection on all financial resource lookups

---

## 9. Dependencies on Phase 01–09

- User authentication and role system (Phase 01–07) — **preserved**
- Property model relationships (payments, commissions) — **preserved**
- CustomerProfile model — **preserved**
- `requests.manage` permission pattern — **reused for `finances.manage`**
- Blade layout palette (`#123C32`, `#D4B477`, `#F7F7F2`, `#252A28`) — **reused**
- EN/TA/SI localization pattern — **reused**
- `MySqlDatabaseTestCase` test base — **reused**

---

## 10. Open Questions for Approval

1. **Schema:** No new migrations needed — all tables exist. Confirm this is acceptable.
2. **Payment gateway:** No external payment gateway integration (Stripe, etc.) requested — payments are recorded manually. Confirm this is the intended approach.
3. **Currency:** LKR default with USD option (consistent with existing buy/sell requests). Confirm no other currencies needed.
4. **Receipt format:** HTML view for now; PDF generation can be added later. Confirm HTML receipt is acceptable for Phase 10.
5. **Expense categories:** Free-text category field (string 100) — confirm no predefined category list needed.

---

## Stop Condition

This is a **read-only audit only**. No code, migrations, views, controllers, or tests have been created or modified. All findings are documented above. Implementation must not begin without explicit approval.

**Deliverables ready:** `PHASE10_ARCHITECTURE_AUDIT.md` (this document) and `PHASE10_IMPLEMENTATION_ROADMAP.md` (below).
