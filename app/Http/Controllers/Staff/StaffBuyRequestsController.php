<?php

namespace App\Http\Controllers\Staff;

use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\StaffRequestFilterRequest;
use App\Models\BuyRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffBuyRequestsController extends Controller
{
    /**
     * Approved staff-only transition matrix (New -> Reviewing, Reviewing -> Matched|Closed).
     *
     * @var array<string, array<int, RequestStatus>>
     */
    private const STAFF_TRANSITIONS = [
        'new' => [RequestStatus::Reviewing],
        'reviewing' => [RequestStatus::Matched, RequestStatus::Closed],
    ];

    /**
     * Display a paginated, filterable list of buy requests assigned to the authenticated staff member.
     */
    public function index(StaffRequestFilterRequest $request): View
    {
        $staff = $this->resolveAuthorizedStaff();
        $filters = $request->validated();

        $query = BuyRequest::query()
            ->where('assigned_staff_id', $staff->id)
            ->with([
                'customerProfile:id,user_id,phone',
                'customerProfile.user:id,name,email',
                'preferredProvince:id,name',
                'preferredDistrict:id,name',
                'preferredCity:id,name',
                'propertyCategory:id,name',
            ]);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['date_from'])) {
            $from = Carbon::createFromFormat('Y-m-d', $filters['date_from'], config('app.timezone'))->startOfDay();
            $query->where('created_at', '>=', $from);
        }

        if (! empty($filters['date_to'])) {
            $to = Carbon::createFromFormat('Y-m-d', $filters['date_to'], config('app.timezone'))->endOfDay();
            $query->where('created_at', '<=', $to);
        }

        $buyRequests = $query
            ->latest('created_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $summaryCounts = BuyRequest::query()
            ->where('assigned_staff_id', $staff->id)
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as new_count', [RequestStatus::New->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as reviewing', [RequestStatus::Reviewing->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as matched', [RequestStatus::Matched->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as closed', [RequestStatus::Closed->value])
            ->first();

        return view('staff.buy-requests.index', [
            'buyRequests' => $buyRequests,
            'statuses' => RequestStatus::cases(),
            'filters' => $filters,
            'summaryCounts' => [
                'total' => (int) ($summaryCounts?->total ?? 0),
                'new' => (int) ($summaryCounts?->new_count ?? 0),
                'reviewing' => (int) ($summaryCounts?->reviewing ?? 0),
                'matched' => (int) ($summaryCounts?->matched ?? 0),
                'closed' => (int) ($summaryCounts?->closed ?? 0),
            ],
        ]);
    }

    /**
     * Display details and permitted staff controls for an assigned buy request.
     */
    public function show(string $locale, BuyRequest $buyRequest): View
    {
        $staff = $this->resolveAuthorizedStaff();
        $this->ensureAssignedToStaff($buyRequest, $staff);

        $buyRequest->load([
            'customerProfile.user:id,name,email',
            'preferredProvince:id,name',
            'preferredDistrict:id,name',
            'preferredCity:id,name',
            'propertyCategory:id,name',
        ]);

        return view('staff.buy-requests.show', [
            'buyRequest' => $buyRequest,
            'allowedStaffTransitions' => $this->allowedStaffTransitions($buyRequest->status),
        ]);
    }

    /**
     * Update an assigned buy request status within the approved staff transition rules.
     */
    public function updateStatus(Request $request, string $locale, BuyRequest $buyRequest): RedirectResponse
    {
        $staff = $this->resolveAuthorizedStaff();
        $this->ensureAssignedToStaff($buyRequest, $staff);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::enum(RequestStatus::class)],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'status.required' => __('ui.staff_request_invalid_transition'),
            'status.enum' => __('ui.staff_request_invalid_transition'),
            'note.max' => __('ui.request_note_max'),
        ]);

        $targetStatus = RequestStatus::from($validated['status']);
        $note = trim((string) ($validated['note'] ?? ''));

        $result = DB::transaction(function () use ($buyRequest, $staff, $targetStatus, $note): string {
            $locked = BuyRequest::query()->whereKey($buyRequest->id)->lockForUpdate()->first();

            if (! $locked || $locked->assigned_staff_id === null || (int) $locked->assigned_staff_id !== (int) $staff->id) {
                return 'forbidden';
            }

            if (
                ! in_array($targetStatus, $this->allowedStaffTransitions($locked->status), true)
                || ! $locked->status->canTransitionTo($targetStatus)
            ) {
                return 'invalid_transition';
            }

            $locked->status = $targetStatus;

            if ($note !== '') {
                $locked->internal_notes = $this->appendInternalNote(
                    $locked->internal_notes,
                    $staff,
                    'Status: '.$targetStatus->value,
                    $note,
                );
            }

            $locked->save();

            return 'updated';
        });

        if ($result === 'forbidden') {
            abort(403, __('ui.unauthorized_access'));
        }

        if ($result === 'invalid_transition') {
            return redirect()
                ->route('staff.buy.request.show', ['locale' => app()->getLocale(), 'buyRequest' => $buyRequest->id])
                ->with('error', __('ui.staff_request_invalid_transition'));
        }

        return redirect()
            ->route('staff.buy.request.show', ['locale' => app()->getLocale(), 'buyRequest' => $buyRequest->id])
            ->with('success', __('ui.request_status_updated_successfully'));
    }

    /**
     * Append a timestamped internal staff note without altering customer requirements.
     */
    public function storeNote(Request $request, string $locale, BuyRequest $buyRequest): RedirectResponse
    {
        $staff = $this->resolveAuthorizedStaff();
        $this->ensureAssignedToStaff($buyRequest, $staff);

        $validated = $request->validate([
            'note' => ['required', 'string', 'max:500'],
        ], [
            'note.required' => __('ui.request_note_required'),
            'note.max' => __('ui.request_note_max'),
        ]);

        $note = trim($validated['note']);
        if ($note === '') {
            return redirect()
                ->route('staff.buy.request.show', ['locale' => app()->getLocale(), 'buyRequest' => $buyRequest->id])
                ->withErrors(['note' => __('ui.request_note_required')]);
        }

        $result = DB::transaction(function () use ($buyRequest, $staff, $note): bool {
            $locked = BuyRequest::query()->whereKey($buyRequest->id)->lockForUpdate()->first();

            if (! $locked || $locked->assigned_staff_id === null || (int) $locked->assigned_staff_id !== (int) $staff->id) {
                return false;
            }

            $locked->internal_notes = $this->appendInternalNote($locked->internal_notes, $staff, 'Note', $note);
            $locked->save();

            return true;
        });

        if (! $result) {
            abort(403, __('ui.unauthorized_access'));
        }

        return redirect()
            ->route('staff.buy.request.show', ['locale' => app()->getLocale(), 'buyRequest' => $buyRequest->id])
            ->with('success', __('ui.request_note_added_successfully'));
    }

    /**
     * Ensure the authenticated user holds staff role and requests.manage permission.
     */
    private function resolveAuthorizedStaff(): User
    {
        $user = Auth::user();

        if (! $user || ! $user->isStaff() || ! $user->hasPermission('requests.manage')) {
            abort(403, __('ui.unauthorized_access'));
        }

        return $user;
    }

    /**
     * Enforce strict assignment ownership for staff buy request operations.
     */
    private function ensureAssignedToStaff(BuyRequest $buyRequest, User $staff): void
    {
        if ($buyRequest->assigned_staff_id === null || (int) $buyRequest->assigned_staff_id !== (int) $staff->id) {
            abort(403, __('ui.unauthorized_access'));
        }
    }

    /**
     * Resolve allowed staff transitions intersected with RequestStatus::allowedTransitions().
     *
     * @return array<int, RequestStatus>
     */
    private function allowedStaffTransitions(RequestStatus $currentStatus): array
    {
        $permitted = self::STAFF_TRANSITIONS[$currentStatus->value] ?? [];

        return array_values(array_filter(
            $currentStatus->allowedTransitions(),
            fn (RequestStatus $target): bool => in_array($target, $permitted, true),
        ));
    }

    /**
     * Append a timestamped internal staff note entry without overwriting existing notes.
     */
    private function appendInternalNote(?string $existingNotes, User $staff, string $action, string $note): string
    {
        $timestamp = Carbon::now(config('app.timezone'))->format('Y-m-d H:i');
        $entry = "[Staff: {$staff->name} | {$action} - {$timestamp}]: {$note}";
        $trimmedExisting = trim((string) $existingNotes);

        return $trimmedExisting === ''
            ? $entry
            : $trimmedExisting."\n\n".$entry;
    }
}
