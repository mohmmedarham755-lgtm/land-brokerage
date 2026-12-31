<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SiteVisitStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminSiteVisitFilterRequest;
use App\Models\CustomerProfile;
use App\Models\Property;
use App\Models\SiteVisit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Illuminate\View\View;

class AdminSiteVisitsController extends Controller
{
    /**
     * Display a paginated, filterable list of all site visits for administrators.
     */
    public function index(AdminSiteVisitFilterRequest $request): View
    {
        $this->authorizeAdminVisitManagement();
        $filters = $request->validated();

        $query = SiteVisit::query()
            ->with([
                'customerProfile:id,user_id,phone',
                'customerProfile.user:id,name,email',
                'property:id,reference_number,city_id,title,publication_status,availability_status',
                'property.city:id,name',
                'assignedStaff:id,name,email',
                'inquiry:id,status',
            ]);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['property_id'])) {
            $query->where('property_id', (int) $filters['property_id']);
        }

        if (! empty($filters['customer_profile_id'])) {
            $query->where('customer_profile_id', (int) $filters['customer_profile_id']);
        }

        if (isset($filters['assigned_staff_id']) && $filters['assigned_staff_id'] !== '') {
            if ($filters['assigned_staff_id'] === 'unassigned') {
                $query->whereNull('assigned_staff_id');
            } else {
                $query->where('assigned_staff_id', (int) $filters['assigned_staff_id']);
            }
        }

        if (! empty($filters['date_from'])) {
            $from = Carbon::createFromFormat('Y-m-d', $filters['date_from'], config('app.timezone'))->startOfDay();
            $query->where('requested_at', '>=', $from);
        }

        if (! empty($filters['date_to'])) {
            $to = Carbon::createFromFormat('Y-m-d', $filters['date_to'], config('app.timezone'))->endOfDay();
            $query->where('requested_at', '<=', $to);
        }

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $like = '%'.$search.'%';

            $query->where(function ($q) use ($like): void {
                $q->where('notes', 'like', $like)
                    ->orWhereHas('property', function ($propertyQuery) use ($like): void {
                        $propertyQuery->where('title', 'like', $like)
                            ->orWhere('reference_number', 'like', $like);
                    })
                    ->orWhereHas('customerProfile', function ($profileQuery) use ($like): void {
                        $profileQuery->where('phone', 'like', $like)
                            ->orWhereHas('user', function ($userQuery) use ($like): void {
                                $userQuery->where('name', 'like', $like)
                                    ->orWhere('email', 'like', $like);
                            });
                    })
                    ->orWhereHas('assignedStaff', function ($staffQuery) use ($like): void {
                        $staffQuery->where('name', 'like', $like);
                    });
            });
        }

        $siteVisits = $query
            ->latest('requested_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $summaryCounts = SiteVisit::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as pending', [SiteVisitStatus::Requested->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as confirmed', [SiteVisitStatus::Confirmed->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as cancelled', [SiteVisitStatus::Cancelled->value])
            ->first();

        $properties = Property::query()
            ->select(['id', 'reference_number', 'title'])
            ->orderBy('title')
            ->get();

        $customers = CustomerProfile::query()
            ->select(['id', 'user_id', 'phone'])
            ->with('user:id,name,email')
            ->get()
            ->sortBy(fn (CustomerProfile $profile): string => $profile->user?->name ?? '')
            ->values();

        $staffMembers = $this->eligibleStaffQuery()->get();

        return view('admin.site-visits.index', [
            'siteVisits' => $siteVisits,
            'statuses' => SiteVisitStatus::cases(),
            'properties' => $properties,
            'customers' => $customers,
            'staffMembers' => $staffMembers,
            'filters' => $filters,
            'summaryCounts' => [
                'total' => (int) ($summaryCounts?->total ?? 0),
                'pending' => (int) ($summaryCounts?->pending ?? 0),
                'confirmed' => (int) ($summaryCounts?->confirmed ?? 0),
                'cancelled' => (int) ($summaryCounts?->cancelled ?? 0),
            ],
        ]);
    }

    /**
     * Display complete details and management controls for a single site visit.
     */
    public function show(string $locale, SiteVisit $siteVisit): View
    {
        $this->authorizeAdminVisitManagement();

        $siteVisit->load([
            'customerProfile.user:id,name,email',
            'property.city.district.province',
            'inquiry:id,property_id,status,contact_name,contact_email,contact_phone,message,created_at',
            'assignedStaff:id,name,email',
        ]);

        return view('admin.site-visits.show', [
            'siteVisit' => $siteVisit,
            'staffMembers' => $this->eligibleStaffQuery()->get(),
            'allowedTransitions' => $siteVisit->status->allowedTransitions(),
        ]);
    }

    /**
     * Approve a pending site visit request (requested -> confirmed), optionally assigning staff.
     */
    public function approve(Request $request, string $locale, SiteVisit $siteVisit): RedirectResponse
    {
        $this->authorizeAdminVisitManagement();

        $validated = $request->validate([
            'assigned_staff_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', UserRole::Staff->value)
                    ->whereNull('deleted_at'),
            ],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'assigned_staff_id.integer' => __('ui.admin_visit_staff_invalid'),
            'assigned_staff_id.exists' => __('ui.admin_visit_staff_invalid'),
            'notes.max' => __('ui.visit_notes_max'),
        ]);

        $updated = DB::transaction(function () use ($siteVisit, $validated): bool {
            $lockedVisit = SiteVisit::query()->whereKey($siteVisit->id)->lockForUpdate()->first();

            if (! $lockedVisit || ! $lockedVisit->status->canTransitionTo(SiteVisitStatus::Confirmed)) {
                return false;
            }

            $lockedVisit->status = SiteVisitStatus::Confirmed;

            if (array_key_exists('assigned_staff_id', $validated) && $validated['assigned_staff_id'] !== null) {
                $lockedVisit->assigned_staff_id = (int) $validated['assigned_staff_id'];
            }

            if (! empty(trim((string) ($validated['notes'] ?? '')))) {
                $lockedVisit->notes = $this->appendAuditNote(
                    $lockedVisit->notes,
                    'Approved',
                    trim((string) $validated['notes']),
                );
            }

            $lockedVisit->save();

            return true;
        });

        if (! $updated) {
            return redirect()
                ->route('admin.site.visit.show', ['locale' => app()->getLocale(), 'siteVisit' => $siteVisit->id])
                ->with('error', __('ui.admin_visit_invalid_transition'));
        }

        return redirect()
            ->route('admin.site.visit.show', ['locale' => app()->getLocale(), 'siteVisit' => $siteVisit->id])
            ->with('success', __('ui.admin_visit_approved_successfully'));
    }

    /**
     * Reject a pending site visit request (requested -> cancelled) with a recorded reason.
     */
    public function reject(Request $request, string $locale, SiteVisit $siteVisit): RedirectResponse
    {
        $this->authorizeAdminVisitManagement();

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'reason.required' => __('ui.admin_visit_reason_required'),
            'reason.max' => __('ui.visit_notes_max'),
        ]);

        $updated = DB::transaction(function () use ($siteVisit, $validated): bool {
            $lockedVisit = SiteVisit::query()->whereKey($siteVisit->id)->lockForUpdate()->first();

            if (! $lockedVisit || $lockedVisit->status !== SiteVisitStatus::Requested) {
                return false;
            }

            $lockedVisit->status = SiteVisitStatus::Cancelled;
            $lockedVisit->notes = $this->appendAuditNote(
                $lockedVisit->notes,
                'Rejected',
                trim($validated['reason']),
            );
            $lockedVisit->save();

            return true;
        });

        if (! $updated) {
            return redirect()
                ->route('admin.site.visit.show', ['locale' => app()->getLocale(), 'siteVisit' => $siteVisit->id])
                ->with('error', __('ui.admin_visit_invalid_transition'));
        }

        return redirect()
            ->route('admin.site.visit.show', ['locale' => app()->getLocale(), 'siteVisit' => $siteVisit->id])
            ->with('success', __('ui.admin_visit_rejected_successfully'));
    }

    /**
     * Schedule or reschedule a non-terminal site visit using the existing requested_at column.
     */
    public function reschedule(Request $request, string $locale, SiteVisit $siteVisit): RedirectResponse
    {
        $this->authorizeAdminVisitManagement();

        $validator = validator($request->only(['scheduled_date', 'scheduled_time', 'reason']), [
            'scheduled_date' => ['required', 'date_format:Y-m-d'],
            'scheduled_time' => ['required', 'date_format:H:i'],
            'reason' => ['nullable', 'string', 'max:500'],
        ], [
            'scheduled_date.required' => __('ui.visit_preferred_date_required'),
            'scheduled_date.date_format' => __('ui.visit_preferred_date_invalid'),
            'scheduled_time.required' => __('ui.visit_preferred_time_required'),
            'scheduled_time.date_format' => __('ui.visit_preferred_time_invalid'),
            'reason.max' => __('ui.visit_notes_max'),
        ]);

        $scheduledAt = null;
        $validator->after(function (Validator $validator) use ($request, &$scheduledAt): void {
            if ($validator->errors()->hasAny(['scheduled_date', 'scheduled_time'])) {
                return;
            }

            $date = (string) $request->input('scheduled_date');
            $time = (string) $request->input('scheduled_time');
            $dateTimeString = $date.' '.$time;
            $timezone = config('app.timezone');

            $parsed = Carbon::createFromFormat('Y-m-d H:i', $dateTimeString, $timezone);

            if (! $parsed || $parsed->format('Y-m-d H:i') !== $dateTimeString) {
                $validator->errors()->add('scheduled_date', __('ui.visit_preferred_date_invalid'));

                return;
            }

            $now = Carbon::now($timezone);

            if ($parsed->lte($now)) {
                $field = $date === $now->format('Y-m-d') ? 'scheduled_time' : 'scheduled_date';
                $validator->errors()->add($field, __('ui.visit_preferred_datetime_future'));

                return;
            }

            $scheduledAt = $parsed->seconds(0);
        });

        $validated = $validator->validate();

        $updated = DB::transaction(function () use ($siteVisit, $scheduledAt, $validated): bool {
            $lockedVisit = SiteVisit::query()->whereKey($siteVisit->id)->lockForUpdate()->first();

            if (! $lockedVisit || $lockedVisit->status->isTerminal()) {
                return false;
            }

            $lockedVisit->requested_at = $scheduledAt;

            if (! empty(trim((string) ($validated['reason'] ?? '')))) {
                $lockedVisit->notes = $this->appendAuditNote(
                    $lockedVisit->notes,
                    'Rescheduled',
                    trim((string) $validated['reason']),
                );
            }

            $lockedVisit->save();

            return true;
        });

        if (! $updated) {
            return redirect()
                ->route('admin.site.visit.show', ['locale' => app()->getLocale(), 'siteVisit' => $siteVisit->id])
                ->with('error', __('ui.admin_visit_cannot_reschedule_terminal'));
        }

        return redirect()
            ->route('admin.site.visit.show', ['locale' => app()->getLocale(), 'siteVisit' => $siteVisit->id])
            ->with('success', __('ui.admin_visit_rescheduled_successfully'));
    }

    /**
     * Assign or unassign an eligible staff member to a non-terminal site visit.
     */
    public function assign(Request $request, string $locale, SiteVisit $siteVisit): RedirectResponse
    {
        $this->authorizeAdminVisitManagement();

        $validated = $request->validate([
            'assigned_staff_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', UserRole::Staff->value)
                    ->whereNull('deleted_at'),
            ],
        ], [
            'assigned_staff_id.integer' => __('ui.admin_visit_staff_invalid'),
            'assigned_staff_id.exists' => __('ui.admin_visit_staff_invalid'),
        ]);

        $updated = DB::transaction(function () use ($siteVisit, $validated): bool {
            $lockedVisit = SiteVisit::query()->whereKey($siteVisit->id)->lockForUpdate()->first();

            if (! $lockedVisit || $lockedVisit->status->isTerminal()) {
                return false;
            }

            $lockedVisit->assigned_staff_id = isset($validated['assigned_staff_id'])
                ? (int) $validated['assigned_staff_id']
                : null;
            $lockedVisit->save();

            return true;
        });

        if (! $updated) {
            return redirect()
                ->route('admin.site.visit.show', ['locale' => app()->getLocale(), 'siteVisit' => $siteVisit->id])
                ->with('error', __('ui.admin_visit_cannot_assign_terminal'));
        }

        $message = isset($validated['assigned_staff_id'])
            ? __('ui.admin_visit_staff_assigned_successfully')
            : __('ui.admin_visit_staff_unassigned_successfully');

        return redirect()
            ->route('admin.site.visit.show', ['locale' => app()->getLocale(), 'siteVisit' => $siteVisit->id])
            ->with('success', $message);
    }

    /**
     * Transition a site visit status according to the allowed SiteVisitStatus workflow.
     */
    public function updateStatus(Request $request, string $locale, SiteVisit $siteVisit): RedirectResponse
    {
        $this->authorizeAdminVisitManagement();

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::enum(SiteVisitStatus::class)],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'status.required' => __('ui.admin_visit_invalid_transition'),
            'status.enum' => __('ui.admin_visit_invalid_transition'),
            'notes.max' => __('ui.visit_notes_max'),
        ]);

        $targetStatus = SiteVisitStatus::from($validated['status']);

        $updated = DB::transaction(function () use ($siteVisit, $targetStatus, $validated): bool {
            $lockedVisit = SiteVisit::query()->whereKey($siteVisit->id)->lockForUpdate()->first();

            if (! $lockedVisit || ! $lockedVisit->status->canTransitionTo($targetStatus)) {
                return false;
            }

            $lockedVisit->status = $targetStatus;

            if (! empty(trim((string) ($validated['notes'] ?? '')))) {
                $lockedVisit->notes = $this->appendAuditNote(
                    $lockedVisit->notes,
                    'Status: '.$targetStatus->value,
                    trim((string) $validated['notes']),
                );
            }

            $lockedVisit->save();

            return true;
        });

        if (! $updated) {
            return redirect()
                ->route('admin.site.visit.show', ['locale' => app()->getLocale(), 'siteVisit' => $siteVisit->id])
                ->with('error', __('ui.admin_visit_invalid_transition'));
        }

        return redirect()
            ->route('admin.site.visit.show', ['locale' => app()->getLocale(), 'siteVisit' => $siteVisit->id])
            ->with('success', __('ui.admin_visit_status_updated_successfully'));
    }

    /**
     * Cancel a requested or confirmed site visit with a recorded reason.
     */
    public function cancel(Request $request, string $locale, SiteVisit $siteVisit): RedirectResponse
    {
        $this->authorizeAdminVisitManagement();

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'reason.required' => __('ui.admin_visit_reason_required'),
            'reason.max' => __('ui.visit_notes_max'),
        ]);

        $updated = DB::transaction(function () use ($siteVisit, $validated): bool {
            $lockedVisit = SiteVisit::query()->whereKey($siteVisit->id)->lockForUpdate()->first();

            if (! $lockedVisit || ! $lockedVisit->status->canTransitionTo(SiteVisitStatus::Cancelled)) {
                return false;
            }

            $lockedVisit->status = SiteVisitStatus::Cancelled;
            $lockedVisit->notes = $this->appendAuditNote(
                $lockedVisit->notes,
                'Cancelled',
                trim($validated['reason']),
            );
            $lockedVisit->save();

            return true;
        });

        if (! $updated) {
            return redirect()
                ->route('admin.site.visit.show', ['locale' => app()->getLocale(), 'siteVisit' => $siteVisit->id])
                ->with('error', __('ui.admin_visit_invalid_transition'));
        }

        return redirect()
            ->route('admin.site.visit.show', ['locale' => app()->getLocale(), 'siteVisit' => $siteVisit->id])
            ->with('success', __('ui.admin_visit_cancelled_successfully'));
    }

    /**
     * Ensure the authenticated user holds admin role and site_visits.manage permission.
     */
    private function authorizeAdminVisitManagement(): void
    {
        $user = Auth::user();

        if (! $user || ! $user->isAdmin() || ! $user->hasPermission('site_visits.manage')) {
            abort(403, __('ui.unauthorized_access'));
        }
    }

    /**
     * Build a query scoped strictly to eligible active staff members.
     */
    private function eligibleStaffQuery()
    {
        return User::query()
            ->where('role', UserRole::Staff->value)
            ->select(['id', 'name', 'email'])
            ->orderBy('name');
    }

    /**
     * Append a timestamped admin audit entry to the existing site_visits.notes column.
     */
    private function appendAuditNote(?string $existingNotes, string $action, string $reason): string
    {
        $timestamp = Carbon::now(config('app.timezone'))->format('Y-m-d H:i');
        $entry = "[{$action} - {$timestamp}]: {$reason}";
        $trimmedExisting = trim((string) $existingNotes);

        return $trimmedExisting === ''
            ? $entry
            : $trimmedExisting."\n\n".$entry;
    }
}
