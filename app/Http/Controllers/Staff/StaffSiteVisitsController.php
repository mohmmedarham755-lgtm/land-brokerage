<?php

namespace App\Http\Controllers\Staff;

use App\Enums\SiteVisitStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\StaffSiteVisitFilterRequest;
use App\Models\Property;
use App\Models\SiteVisit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffSiteVisitsController extends Controller
{
    /**
     * @var array<int, SiteVisitStatus>
     */
    private const STAFF_ALLOWED_TARGET_STATUSES = [
        SiteVisitStatus::Completed,
        SiteVisitStatus::NoShow,
    ];

    /**
     * Display a paginated, filterable list of site visits assigned to the authenticated staff member.
     */
    public function index(StaffSiteVisitFilterRequest $request): View
    {
        $staff = $this->resolveAuthorizedStaff();
        $filters = $request->validated();

        $query = SiteVisit::query()
            ->where('assigned_staff_id', $staff->id)
            ->with([
                'customerProfile:id,user_id,phone',
                'customerProfile.user:id,name,email',
                'property:id,reference_number,city_id,title',
                'property.city:id,name',
                'inquiry:id,status',
            ]);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['property_id'])) {
            $query->where('property_id', (int) $filters['property_id']);
        }

        if (! empty($filters['visit_date'])) {
            $dayStart = Carbon::createFromFormat('Y-m-d', $filters['visit_date'], config('app.timezone'))->startOfDay();
            $dayEnd = $dayStart->copy()->endOfDay();
            $query->whereBetween('requested_at', [$dayStart, $dayEnd]);
        }

        $siteVisits = $query
            ->latest('requested_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $summaryCounts = SiteVisit::query()
            ->where('assigned_staff_id', $staff->id)
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as pending', [SiteVisitStatus::Requested->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as confirmed', [SiteVisitStatus::Confirmed->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as completed', [SiteVisitStatus::Completed->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as no_show', [SiteVisitStatus::NoShow->value])
            ->first();

        $assignedProperties = Property::query()
            ->whereHas('siteVisits', fn ($q) => $q->where('assigned_staff_id', $staff->id))
            ->select(['id', 'reference_number', 'title'])
            ->orderBy('title')
            ->get();

        return view('staff.site-visits.index', [
            'siteVisits' => $siteVisits,
            'statuses' => SiteVisitStatus::cases(),
            'properties' => $assignedProperties,
            'filters' => $filters,
            'summaryCounts' => [
                'total' => (int) ($summaryCounts?->total ?? 0),
                'pending' => (int) ($summaryCounts?->pending ?? 0),
                'confirmed' => (int) ($summaryCounts?->confirmed ?? 0),
                'completed' => (int) ($summaryCounts?->completed ?? 0),
                'no_show' => (int) ($summaryCounts?->no_show ?? 0),
            ],
        ]);
    }

    /**
     * Display complete details of a site visit assigned to the authenticated staff member.
     */
    public function show(string $locale, SiteVisit $siteVisit): View
    {
        $staff = $this->resolveAuthorizedStaff();
        $this->ensureAssignedToStaff($siteVisit, $staff);

        $siteVisit->load([
            'customerProfile.user:id,name,email',
            'property.city.district.province',
            'inquiry:id,property_id,status,contact_name,contact_email,contact_phone,message,created_at',
        ]);

        $allowedStaffTransitions = $this->allowedStaffTransitions($siteVisit->status);

        return view('staff.site-visits.show', [
            'siteVisit' => $siteVisit,
            'allowedStaffTransitions' => $allowedStaffTransitions,
        ]);
    }

    /**
     * Update an assigned confirmed site visit status to completed or no_show.
     */
    public function updateStatus(Request $request, string $locale, SiteVisit $siteVisit): RedirectResponse
    {
        $staff = $this->resolveAuthorizedStaff();
        $this->ensureAssignedToStaff($siteVisit, $staff);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::enum(SiteVisitStatus::class)],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'status.required' => __('ui.staff_visit_invalid_transition'),
            'status.enum' => __('ui.staff_visit_invalid_transition'),
            'note.max' => __('ui.visit_notes_max'),
        ]);

        $targetStatus = SiteVisitStatus::from($validated['status']);

        if (! in_array($targetStatus, self::STAFF_ALLOWED_TARGET_STATUSES, true)) {
            return redirect()
                ->route('staff.site.visit.show', ['locale' => app()->getLocale(), 'siteVisit' => $siteVisit->id])
                ->with('error', __('ui.staff_visit_invalid_transition'));
        }

        $result = DB::transaction(function () use ($siteVisit, $staff, $targetStatus, $validated): string {
            $lockedVisit = SiteVisit::query()
                ->whereKey($siteVisit->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedVisit || $lockedVisit->assigned_staff_id === null || (int) $lockedVisit->assigned_staff_id !== (int) $staff->id) {
                return 'forbidden';
            }

            if (
                ! in_array($targetStatus, $this->allowedStaffTransitions($lockedVisit->status), true)
                || ! $lockedVisit->status->canTransitionTo($targetStatus)
            ) {
                return 'invalid_transition';
            }

            $lockedVisit->status = $targetStatus;

            $note = trim((string) ($validated['note'] ?? ''));
            if ($note !== '') {
                $lockedVisit->notes = $this->appendStaffNote(
                    $lockedVisit->notes,
                    $staff,
                    'Status: '.$targetStatus->value,
                    $note,
                );
            }

            $lockedVisit->save();

            return 'updated';
        });

        if ($result === 'forbidden') {
            abort(403, __('ui.unauthorized_access'));
        }

        if ($result === 'invalid_transition') {
            return redirect()
                ->route('staff.site.visit.show', ['locale' => app()->getLocale(), 'siteVisit' => $siteVisit->id])
                ->with('error', __('ui.staff_visit_invalid_transition'));
        }

        return redirect()
            ->route('staff.site.visit.show', ['locale' => app()->getLocale(), 'siteVisit' => $siteVisit->id])
            ->with('success', __('ui.staff_visit_status_updated_successfully'));
    }

    /**
     * Append a timestamped staff visit note without overwriting existing customer or admin notes.
     */
    public function storeNote(Request $request, string $locale, SiteVisit $siteVisit): RedirectResponse
    {
        $staff = $this->resolveAuthorizedStaff();
        $this->ensureAssignedToStaff($siteVisit, $staff);

        $validated = $request->validate([
            'note' => ['required', 'string', 'max:500'],
        ], [
            'note.required' => __('ui.staff_visit_note_required'),
            'note.max' => __('ui.visit_notes_max'),
        ]);

        $note = trim($validated['note']);
        if ($note === '') {
            return redirect()
                ->route('staff.site.visit.show', ['locale' => app()->getLocale(), 'siteVisit' => $siteVisit->id])
                ->withErrors(['note' => __('ui.staff_visit_note_required')]);
        }

        $result = DB::transaction(function () use ($siteVisit, $staff, $note): bool {
            $lockedVisit = SiteVisit::query()
                ->whereKey($siteVisit->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedVisit || $lockedVisit->assigned_staff_id === null || (int) $lockedVisit->assigned_staff_id !== (int) $staff->id) {
                return false;
            }

            $lockedVisit->notes = $this->appendStaffNote($lockedVisit->notes, $staff, 'Note', $note);
            $lockedVisit->save();

            return true;
        });

        if (! $result) {
            abort(403, __('ui.unauthorized_access'));
        }

        return redirect()
            ->route('staff.site.visit.show', ['locale' => app()->getLocale(), 'siteVisit' => $siteVisit->id])
            ->with('success', __('ui.staff_visit_note_added_successfully'));
    }

    /**
     * Ensure the authenticated user holds staff role and site_visits.manage permission.
     */
    private function resolveAuthorizedStaff(): User
    {
        $user = Auth::user();

        if (! $user || ! $user->isStaff() || ! $user->hasPermission('site_visits.manage')) {
            abort(403, __('ui.unauthorized_access'));
        }

        return $user;
    }

    /**
     * Enforce strict assignment ownership for staff site visit operations.
     */
    private function ensureAssignedToStaff(SiteVisit $siteVisit, User $staff): void
    {
        if ($siteVisit->assigned_staff_id === null || (int) $siteVisit->assigned_staff_id !== (int) $staff->id) {
            abort(403, __('ui.unauthorized_access'));
        }
    }

    /**
     * Resolve allowed staff-performable transitions from SiteVisitStatus::allowedTransitions().
     *
     * @return array<int, SiteVisitStatus>
     */
    private function allowedStaffTransitions(SiteVisitStatus $currentStatus): array
    {
        return array_values(array_filter(
            $currentStatus->allowedTransitions(),
            fn (SiteVisitStatus $target): bool => in_array($target, self::STAFF_ALLOWED_TARGET_STATUSES, true),
        ));
    }

    /**
     * Append a timestamped staff note entry to the existing site_visits.notes column.
     */
    private function appendStaffNote(?string $existingNotes, User $staff, string $action, string $note): string
    {
        $timestamp = Carbon::now(config('app.timezone'))->format('Y-m-d H:i');
        $entry = "[Staff: {$staff->name} | {$action} - {$timestamp}]: {$note}";
        $trimmedExisting = trim((string) $existingNotes);

        return $trimmedExisting === ''
            ? $entry
            : $trimmedExisting."\n\n".$entry;
    }
}
