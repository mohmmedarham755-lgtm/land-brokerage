# PHASE 10 IMPLEMENTATION ROADMAP

**Project:** Land Brokerage (`C:\Xampp\htdocs\land-brokerage`)
**Phase:** 10 — Finance, Payments & Commissions
**Date:** Wed Dec 30 2026
**Laravel:** 13.48.0 | **PHP:** 8.5.13

---

## Executive Summary

This roadmap outlines the implementation order for Phase 10 — Finance, Payments & Commissions. All database infrastructure already exists (migrations, models, enums, permission). The roadmap builds the application layer in 6 manageable steps, each with dedicated controllers, routes, views, FormRequests, translations, and tests.

**Total estimated steps: 6**
**No schema changes required** — all tables exist from migration `2026_12_23_061106_create_financial_and_settings_tables.php`

---

## Step Order & Dependencies

```
Step 1: Customer Payments (submission + history)
   ↓
Step 2: Admin Payment Management (listing + status + receipts)
   ↓
Step 3: Admin Commission Management (approval + payment)
   ↓
Step 4: Staff Commission Tracking (assigned-only view)
   ↓
Step 5: Expense Management + Financial Dashboard
   ↓
Step 6: Receipt Generation + Financial Reporting
```

**Dependency rationale:** Steps must be sequential because each builds on the financial data model established by the previous step. Admin payment management (Step 2) requires customer payments to exist (Step 1). Commission approval (Step 3) depends on the commission table being populated via property sales, which are tracked through payments.

---

## Step 1: Customer Payment Submission & History

**Objective:** Allow customers to submit payments for properties and view their payment history.

### Deliverables

| Item | File | Status |
|---|---|---|
| Controller | `app/Http/Controllers/Customer/CustomerPaymentController.php` | New |
| FormRequest | `app/Http/Requests/Customer/StorePaymentRequest.php` | New |
| Route | `customer/payments` (GET index, POST store) | New |
| Route | `customer/payments/{payment}` (GET show) | New |
| View | `resources/views/customer/payments/index.blade.php` | New |
| View | `resources/views/customer/payments/show.blade.php` | New |
| Translations | `lang/{en,ta,si}/ui.php` — payment keys | Updated |
| Test | `tests/Feature/Customer/CustomerPaymentsTest.php` | New |

### Controller Methods

| Method | Route | Purpose | Authorization |
|---|---|---|---|
| `index` | `GET /{locale}/customer/payments` | List customer's payment history | `role:customer` + own profile |
| `store` | `POST /{locale}/customer/payments` | Submit a new payment | `role:customer` + own profile |
| `show` | `GET /{locale}/customer/payments/{payment}` | View payment details | `role:customer` + ownership check |

### Validation Rules (StorePaymentRequest)

- `property_id` — required, exists in properties table
- `amount` — required, numeric, min 0.01, max 9999999999.99
- `currency` — required, in [LKR, USD]
- `notes` — optional, string, max 1000

### Server-Side Protections

- `customer_profile_id` forced from authenticated user's profile — never trusted from input
- `status` forced to `PaymentStatus::Pending` — never trusted from input
- `recorded_by` forced to authenticated user — never trusted from input
- `reference_number` auto-generated server-side
- Ownership check on `show` — customer can only view their own payments

### Test Coverage (CustomerPaymentsTest)

| Test | Description |
|---|---|
| Guest redirected to login | Unauthenticated access blocked |
| Non-customer roles receive 403 | Staff/admin cannot access customer payment routes |
| Customer can submit payment | Valid payment created with correct status |
| Privileged fields ignored | `customer_profile_id`, `status`, `recorded_by` tampering ignored |
| Payment history isolates own records | Customer sees only their own payments |
| Payment details hide from others | IDOR protection on show route |
| Currency validation | Invalid currency rejected |
| Amount validation | Negative/zero amount rejected |
| All 3 locales render | EN/TA/SI translation keys present |

---

## Step 2: Admin Payment Management

**Objective:** Allow admins to list, filter, view, and update payment statuses; generate receipts.

### Deliverables

| Item | File | Status |
|---|---|---|
| Controller | `app/Http/Controllers/Admin/AdminPaymentController.php` | New |
| FormRequest | `app/Http/Requests/Admin/UpdatePaymentStatusRequest.php` | New |
| Route | `admin/payments` (GET index) | New |
| Route | `admin/payments/{payment}` (GET show, PATCH status) | New |
| Route | `admin/payments/{payment}/receipt` (GET download) | New |
| View | `resources/views/admin/payments/index.blade.php` | New |
| View | `resources/views/admin/payments/show.blade.php` | New |
| Translations | `lang/{en,ta,si}/ui.php` — admin payment keys | Updated |
| Test | `tests/Feature/Admin/AdminPaymentsTest.php` | New |

### Controller Methods

| Method | Route | Purpose | Authorization |
|---|---|---|---|
| `index` | `GET /{locale}/admin/payments` | List all payments with filters | `role:admin` + `finances.manage` |
| `show` | `GET /{locale}/admin/payments/{payment}` | View payment details | `role:admin` + `finances.manage` |
| `updateStatus` | `PATCH /{locale}/admin/payments/{payment}/status` | Change payment status | `role:admin` + `finances.manage` |
| `downloadReceipt` | `GET /{locale}/admin/payments/{payment}/receipt` | Download payment receipt | `role:admin` + `finances.manage` |

### Filters (index)
- `status` — PaymentStatus enum
- `currency` — LKR or USD
- `date_from` / `date_to` — date range
- `search` — reference number, customer name, property reference

### Status Transitions (PaymentStatus)
- `Pending` → `Paid`, `Cancelled`
- `Paid` → `Reconciled`
- `Reconciled` → terminal
- `Cancelled` → terminal

### Test Coverage (AdminPaymentsTest)

| Test | Description |
|---|---|
| Non-admin roles receive 403 | Customer/staff blocked |
| Admin without finances.manage permission receives 403 | Permission enforcement |
| Admin can list and filter payments | Filters work correctly |
| Admin can update payment status | Valid transitions accepted |
| Invalid transitions rejected | Invalid transitions blocked with error |
| Receipt generation | Receipt contains correct data |
| Payment status changes recorded in ActivityLog | Audit trail |
| Internal notes preserved on status change | Append-only notes |
| IDOR protection | Admin can access any payment (admin scope) |
| All 3 locales render | EN/TA/SI translation keys present |

---

## Step 3: Admin Commission Management

**Objective:** Allow admins to list commissions, approve them, and mark them as paid.

### Deliverables

| Item | File | Status |
|---|---|---|
| Controller | `app/Http/Controllers/Admin/AdminCommissionController.php` | New |
| FormRequest | `app/Http/Requests/Admin/UpdateCommissionStatusRequest.php` | New |
| Route | `admin/commissions` (GET index) | New |
| Route | `admin/commissions/{commission}` (GET show, PATCH approve, PATCH pay) | New |
| View | `resources/views/admin/commissions/index.blade.php` | New |
| View | `resources/views/admin/commissions/show.blade.php` | New |
| Translations | `lang/{en,ta,si}/ui.php` — commission keys | Updated |
| Test | `tests/Feature/Admin/AdminCommissionsTest.php` | New |

### Controller Methods

| Method | Route | Purpose | Authorization |
|---|---|---|---|
| `index` | `GET /{locale}/admin/commissions` | List all commissions | `role:admin` + `finances.manage` |
| `show` | `GET /{locale}/admin/commissions/{commission}` | View commission details | `role:admin` + `finances.manage` |
| `approve` | `PATCH /{locale}/admin/commissions/{commission}/approve` | Approve pending commission | `role:admin` + `finances.manage` |
| `pay` | `PATCH /{locale}/admin/commissions/{commission}/pay` | Mark commission as paid | `role:admin` + `finances.manage` |

### Status Transitions (CommissionStatus)
- `Pending` → `Approved`, `Cancelled`
- `Approved` → `Paid`
- `Paid` → terminal
- `Cancelled` → terminal

### Test Coverage (AdminCommissionsTest)

| Test | Description |
|---|---|
| Non-admin roles receive 403 | Customer/staff blocked |
| Admin can list commissions | All commissions visible |
| Admin can approve pending commission | Status changes to Approved |
| Admin can pay approved commission | Status changes to Paid, paid_at set |
| Invalid transitions rejected | Invalid transitions blocked |
| Commission amount calculation | rate_percent × basis_amount verified |
| Internal notes preserved | Append-only notes on status change |
| IDOR protection | Admin can access any commission |
| All 3 locales render | EN/TA/SI translation keys present |

---

## Step 4: Staff Commission Tracking

**Objective:** Allow staff to view only their assigned commissions.

### Deliverables

| Item | File | Status |
|---|---|---|
| Controller | `app/Http/Controllers/Staff/StaffCommissionController.php` | New |
| Route | `staff/commissions` (GET index) | New |
| Route | `staff/commissions/{commission}` (GET show) | New |
| View | `resources/views/staff/commissions/index.blade.php` | New |
| View | `resources/views/staff/commissions/show.blade.php` | New |
| Translations | `lang/{en,ta,si}/ui.php` — staff commission keys | Updated |
| Test | `tests/Feature/Staff/StaffCommissionsTest.php` | New |

### Controller Methods

| Method | Route | Purpose | Authorization |
|---|---|---|---|
| `index` | `GET /{locale}/staff/commissions` | List staff's assigned commissions | `role:staff` + own staff_id |
| `show` | `GET /{locale}/staff/commissions/{commission}` | View commission details | `role:staff` + ownership check |

### Server-Side Protections
- Query scoped to `staff_id` = authenticated user's ID
- Ownership check on `show` — staff can only view their own commissions
- No status changes allowed for staff (admin-only)

### Test Coverage (StaffCommissionsTest)

| Test | Description |
|---|---|
| Non-staff roles receive 403 | Customer/admin blocked |
| Staff sees only own commissions | Assigned-scoping enforced |
| IDOR protection | Staff cannot view other staff's commissions |
| Commission details viewable | Staff can view their own commission details |
| No status changes for staff | Approve/pay routes not available to staff |
| All 3 locales render | EN/TA/SI translation keys present |

---

## Step 5: Expense Management & Financial Dashboard

**Objective:** Allow admins to record expenses and view a financial dashboard with key metrics.

### Deliverables

| Item | File | Status |
|---|---|---|
| Controller | `app/Http/Controllers/Admin/AdminExpenseController.php` | New |
| Controller | `app/Http/Controllers/Admin/AdminFinanceController.php` | New |
| FormRequest | `app/Http/Requests/Admin/StoreExpenseRequest.php` | New |
| Route | `admin/expenses` (GET index, POST store) | New |
| Route | `admin/finance` (GET index dashboard) | New |
| View | `resources/views/admin/expenses/index.blade.php` | New |
| View | `resources/views/admin/finance/index.blade.php` | New |
| Translations | `lang/{en,ta,si}/ui.php` — expense/dashboard keys | Updated |
| Test | `tests/Feature/Admin/AdminExpensesTest.php` | New |
| Test | `tests/Feature/Admin/AdminFinanceDashboardTest.php` | New |

### Controller Methods

| Method | Route | Purpose | Authorization |
|---|---|---|---|
| `index` (Expense) | `GET /{locale}/admin/expenses` | List all expenses | `role:admin` + `finances.manage` |
| `store` (Expense) | `POST /{locale}/admin/expenses` | Create new expense | `role:admin` + `finances.manage` |
| `index` (Finance) | `GET /{locale}/admin/finance` | Financial dashboard | `role:admin` + `finances.manage` |

### Expense Validation
- `category` — required, string, max 100
- `description` — required, string, max 255
- `amount` — required, numeric, min 0.01
- `currency` — required, in [LKR, USD]
- `expense_date` — required, date

### Financial Dashboard Metrics
- Total payments received (by status)
- Total commissions paid/pending
- Total expenses (by category)
- Net position (payments - commissions - expenses)
- Recent transactions (payments + commissions + expenses)

### Test Coverage (AdminExpensesTest + AdminFinanceDashboardTest)

| Test | Description |
|---|---|
| Admin can create expense | Valid expense recorded |
| Expense validation | Invalid data rejected |
| Admin can list expenses | All expenses visible |
| Financial dashboard shows metrics | Correct totals and counts |
| Net position calculation | Payments - commissions - expenses |
| Currency consistency | All amounts in correct currency |
| IDOR protection | Admin scope for all financial data |
| All 3 locales render | EN/TA/SI translation keys present |

---

## Step 6: Receipt Generation & Financial Reporting

**Objective:** Allow admins to download payment receipts and view financial reports.

### Deliverables

| Item | File | Status |
|---|---|---|
| Controller | Extend `AdminPaymentController` (receipt download) | Existing + new method |
| Controller | Extend `AdminFinanceController` (reports) | Existing + new method |
| Route | `admin/payments/{payment}/receipt` (GET) | New |
| Route | `admin/finance/reports` (GET reports) | New |
| View | `resources/views/payments/receipt.blade.php` | New |
| View | `resources/views/finance/reports.blade.php` | New |
| Translations | `lang/{en,ta,si}/ui.php` — receipt/report keys | Updated |
| Test | Extend existing test files | Updated |

### Controller Methods

| Method | Route | Purpose | Authorization |
|---|---|---|---|
| `downloadReceipt` | `GET /{locale}/admin/payments/{payment}/receipt` | Download/view receipt | `role:admin` + `finances.manage` |
| `reports` | `GET /{locale}/admin/finance/reports` | View financial reports | `role:admin` + `finances.manage` |

### Receipt Contents
- Reference number
- Payment date
- Customer name and contact
- Property reference
- Amount and currency
- Status
- Recorded by (admin name)
- Notes

### Financial Reports
- Payment summary by status and currency
- Commission summary by status and staff
- Expense summary by category
- Monthly trends (payments in, commissions paid, expenses out)

### Test Coverage (Extended Test Files)

| Test | Description |
|---|---|
| Receipt generation | Receipt contains all required fields |
| Receipt download | PDF or HTML receipt generated |
| Financial reports | Report data matches database |
| Receipt IDOR protection | Admin scope only |
| All 3 locales render | EN/TA/SI translation keys present |

---

## 11. Files Summary

### New Controllers (6)
```
app/Http/Controllers/Customer/CustomerPaymentController.php
app/Http/Controllers/Admin/AdminPaymentController.php
app/Http/Controllers/Admin/AdminCommissionController.php
app/Http/Controllers/Admin/AdminFinanceController.php
app/Http/Controllers/Admin/AdminExpenseController.php
app/Http/Controllers/Staff/StaffCommissionController.php
```

### New FormRequests (4)
```
app/Http/Requests/Customer/StorePaymentRequest.php
app/Http/Requests/Admin/UpdatePaymentStatusRequest.php
app/Http/Requests/Admin/StoreExpenseRequest.php
app/Http/Requests/Admin/UpdateCommissionStatusRequest.php
```

### New Views (12)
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

### Updated Translation Files (3)
```
lang/en/ui.php
lang/ta/ui.php
lang/si/ui.php
```

### New Test Files (6)
```
tests/Feature/Customer/CustomerPaymentsTest.php
tests/Feature/Admin/AdminPaymentsTest.php
tests/Feature/Admin/AdminCommissionsTest.php
tests/Feature/Staff/StaffCommissionsTest.php
tests/Feature/Admin/AdminExpensesTest.php
tests/Feature/Admin/AdminFinanceDashboardTest.php
```

---

## 12. Routes Summary (to be added to routes/web.php)

### Customer routes (role:customer)
```
GET    /{locale}/customer/payments              → customer.payments.index
POST   /{locale}/customer/payments              → customer.payments.store
GET    /{locale}/customer/payments/{payment}    → customer.payments.show
```

### Admin routes (role:admin + finances.manage)
```
GET    /{locale}/admin/payments                 → admin.payments.index
GET    /{locale}/admin/payments/{payment}       → admin.payments.show
PATCH  /{locale}/admin/payments/{payment}/status → admin.payments.status
GET    /{locale}/admin/payments/{payment}/receipt → admin.payments.receipt
GET    /{locale}/admin/commissions              → admin.commissions.index
GET    /{locale}/admin/commissions/{commission}  → admin.commissions.show
PATCH  /{locale}/admin/commissions/{commission}/approve → admin.commissions.approve
PATCH  /{locale}/admin/commissions/{commission}/pay → admin.commissions.pay
GET    /{locale}/admin/expenses                 → admin.expenses.index
POST   /{locale}/admin/expenses                 → admin.expenses.store
GET    /{locale}/admin/finance                  → admin.finance.index
GET    /{locale}/admin/finance/reports          → admin.finance.reports
```

### Staff routes (role:staff)
```
GET    /{locale}/staff/commissions              → staff.commissions.index
GET    /{locale}/staff/commissions/{commission}  → staff.commissions.show
```

---

## 13. Stop Condition

This is a **planning document only**. No code, migrations, views, controllers, FormRequests, routes, or tests have been created or modified. Implementation must not begin without explicit approval.

**Deliverables ready:** `PHASE10_ARCHITECTURE_AUDIT.md` and `PHASE10_IMPLEMENTATION_ROADMAP.md` (this document).
