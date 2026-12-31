# PHASE 10 STEP 3 — COMMISSION BUSINESS RULES AND ARCHITECTURE PROPOSAL

Read-only analysis. No implementation, schema, migration, database, or code changes.

## Inspected artifacts
- `app/Models/Commission.php` — fillable: property_id, staff_id, rate_percent, basis_amount, amount, currency, status, approved_at, paid_at, notes. Relations: property, staff.
- `app/Enums/CommissionStatus.php` — pending, approved, paid, cancelled.
- `app/Models/Property.php` — price (decimal:2), currency, assigned_staff_id, created_by, publication_status, availability_status; relations commissions(), assignedStaff(), creator().
- `app/Models/User.php` — role (UserRole enum), commissions() (staff_id), recordedPayments(), recordedExpenses(), hasPermission('finances.manage').
- `app/Models/Expense.php` — category, description, amount, currency, expense_date, reference_number, receipt_path, recorded_by; precedent for financial-records model.
- `app/Models/Payment.php` — customer-profile payments; precedent for amount/currency/status/paid_at/recorded_by pattern.
- `database/seeders/RolePermissionSeeder.php` — `finances.manage` permission exists; admin receives ALL permissions; staff receives properties/inquiries/customers/requests/site_visits (NOT finances.manage).
- `app/Enums/UserRole.php` — admin / staff / customer roles.

## Existing schema support (commissions table)
id, property_id, staff_id, rate_percent, basis_amount, amount, currency, status, approved_at, paid_at, notes, created_at, updated_at.

## Missing schema requirements
- No transaction/sale-price source linked to commission (basis_amount is the only amount basis).
- No buyer/seller or commission-payer field.
- No company-vs-staff split columns.
- No rejected status (only pending/approved/paid/cancelled).
- No payment-reference or partial-payment amount columns.
- No audit-history table for commission changes.
- No unique constraint to prevent duplicate commissions per property/transaction.

## Business rules proposal

### 1. Commission payer: seller, buyer, or both
- Schema support: none. No payer column on commissions, properties, or any transaction table.
- Missing: payer field / transaction linkage.
- Recommendation: record payer on the commission (add `payer` column or link to a sale transaction). Commission is typically payable by the seller in brokerage, but buyer-paid or shared models are possible.
- Decision required: who pays (seller / buyer / both) and where to store it.

### 2. Commission calculation method: percentage, fixed amount, or configurable per property
- Schema support: `rate_percent` (decimal:4) + `basis_amount` (decimal:2) + `amount` (decimal:2). Supports percentage-of-basis and manual fixed amount.
- Missing: no per-property default rate config; no rule engine.
- Recommendation: commission `amount` = `basis_amount` × `rate_percent` / 100, calculated server-side; allow admin override of `amount` with audit trail. Do not trust user-submitted amount.
- Decision required: default rate source (config vs per-property), whether admin may override calculated amount.

### 3. Commission based on final confirmed sale price
- Schema support: `basis_amount` column can hold final sale price. `Property.price` is list price, not confirmed sale price.
- Missing: no confirmed-sale-price field; no sale transaction record.
- Recommendation: `basis_amount` = final confirmed/agreed sale price at commission creation. Commission created only after a sale is confirmed.
- Decision required: what triggers "final confirmed sale price" (sell-request closure? property availability=sold? separate sale record?).

### 4. Staff commission share and company share
- Schema support: single `amount`, single `staff_id`. No company-share or split columns.
- Missing: company share field, split ratio, split accounting.
- Recommendation: commission `amount` is the staff share; company share tracked outside this table OR add `company_amount` / `split_ratio` columns (schema change, needs approval).
- Decision required: split ratio (e.g. staff/company %), whether stored in commissions or a separate finance ledger, who receives payment.

### 5. Conditions for commission creation
- Schema support: `status` starts at `pending`. Requires property_id + staff_id + basis_amount + rate_percent.
- Missing: no eligibility gate (no sale-status link, no duplicate guard).
- Recommendation: create commission in `pending` status only after the linked property transaction is confirmed sold/completed; one commission per property transaction; staff_id must be the assigned/handling staff, not user-submitted.
- Decision required: eligibility trigger event; who may create (admin only? staff with finances.manage?); duplicate-prevention scope.

### 6. Admin approval and rejection workflow
- Schema support: `status` pending→approved→paid; `approved_at` timestamp; `cancelled` status exists for rejection-like outcome.
- Missing: no `rejected` status; no approver field; no approval comments.
- Recommendation: admin (finances.manage) approves → status=approved, approved_at=now; reject → status=cancelled (or add `rejected` enum case, needs approval); record approver and reason in notes or audit log.
- Decision required: add `rejected` status vs reuse `cancelled`; approver field; rejection reason storage.

### 7. Full and partial commission payments
- Schema support: `status=paid`, `paid_at` timestamp. Single `amount`; no partial-payment tracking.
- Missing: paid-amount column, payment reference, remaining balance.
- Recommendation: mark `status=paid` and `paid_at` only when fully paid; for partial payments, record in notes OR add `paid_amount` + `payment_reference` columns (schema change, needs approval).
- Decision required: partial-payment support; paid_amount/payment_reference columns; payment linkage.

### 8. Cancelled or refunded property transaction handling
- Schema support: `status=cancelled`; `paid_at` nullable.
- Missing: refund tracking, linkage back to property/sale.
- Recommendation: if the underlying sale is cancelled/refunded, set commission status=cancelled; if already paid, require a refund reversal recorded in finance ledger/audit (outside commissions table unless extended).
- Decision required: refund reversal recording; whether commission amount is zeroed or kept for audit.

### 9. Duplicate commission prevention
- Schema support: none (no unique constraint on property_id + transaction).
- Missing: unique index, business-transaction linkage.
- Recommendation: enforce one commission per property (or per sale transaction) via unique index on property_id (or transaction_id once added) at DB level plus server-side check in a transaction with row lock.
- Decision required: duplicate scope (per property vs per sale transaction); unique index approval.

### 10. Financial audit history
- Schema support: none. No audit table; `updated_at` only shows last change.
- Missing: commission audit-log table (commission_id, user_id, action, old_status, new_status, old_amount, new_amount, changed_at, ip).
- Recommendation: create `commission_audit_logs` table; write entries on create, approve, reject/cancel, pay, and any amount/rate change; use DB transaction + row locking for financial mutations.
- Decision required: audit table name/columns, retention, whether to use existing ActivityLog pattern.

## Authorization model
- `finances.manage` permission exists and is assigned only to admin (per RolePermissionSeeder).
- Commission create/approve/reject/pay = admin-only via `finances.manage`.
- Staff may view only their own commissions (staff_id === auth()->id()); staff must NOT approve/reject/edit rates/mark paid.

## Decisions requiring business-owner approval (summary)
1. Payer (seller/buyer/both) and storage location.
2. Default commission rate source and amount override policy.
3. Definition of "final confirmed sale price" trigger.
4. Staff/company split ratio and storage.
5. Commission creation eligibility trigger and creator role.
6. `rejected` status vs `cancelled`; approver field.
7. Partial-payment support and columns.
8. Refund reversal recording.
9. Duplicate-prevention scope and unique index.
10. Audit table design and retention.

## Recommendation before implementation
Obtain approval on the above 10 decisions, then add any required schema via new migration (no edits to existing migrations), then implement admin + staff commission controllers, views, translations, and feature tests against `land_brokerage_test`.
