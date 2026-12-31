<?php

namespace App\Http\Controllers\Staff;

use App\Enums\RequestStatus;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\StaffRequestFilterRequest;
use App\Models\SellRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffSellRequestsController extends Controller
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
     * Display a paginated, filterable list of sell requests assigned to the authenticated staff member.
     */
    public function index(StaffRequestFilterRequest $request): View
    {
        $staff = $this->resolveAuthorizedStaff();
        $filters = $request->validated();

        $query = SellRequest::query()
            ->where('assigned_staff_id', $staff->id)
            ->with([
                'customerProfile:id,user_id,phone',
                'customerProfile.user:id,name,email',
                'city:id,name,district_id',
                'city.district:id,name',
            ]);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['verification_status'])) {
            $query->where('verification_status', $filters['verification_status']);
        }

        if (! empty($filters['date_from'])) {
            $from = Carbon::createFromFormat('Y-m-d', $filters['date_from'], config('app.timezone'))->startOfDay();
            $query->where('created_at', '>=', $from);
        }

        if (! empty($filters['date_to'])) {
            $to = Carbon::createFromFormat('Y-m-d', $filters['date_to'], config('app.timezone'))->endOfDay();
            $query->where('created_at', '<=', $to);
        }

        $sellRequests = $query
            ->latest('created_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $summaryCounts = SellRequest::query()
            ->where('assigned_staff_id', $staff->id)
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as new_count', [RequestStatus::New->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as reviewing', [RequestStatus::Reviewing->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as matched', [RequestStatus::Matched->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as closed', [RequestStatus::Closed->value])
            ->first();

        return view('staff.sell-requests.index', [
            'sellRequests' => $sellRequests,
            'statuses' => RequestStatus::cases(),
            'verificationStatuses' => VerificationStatus::cases(),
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
     * Display details and permitted staff controls for an assigned sell request.
     */
    public function show(string $locale, SellRequest $sellRequest): View
    {
        $staff = $this->resolveAuthorizedStaff();
        $this->ensureAssignedToStaff($sellRequest, $staff);

        $sellRequest->load([
            'customerProfile.user:id,name,email',
            'city.district.province',
            'verifier:id,name',
        ]);

        return view('staff.sell-requests.show', [
            'sellRequest' => $sellRequest,
            'allowedStaffTransitions' => $this->allowedStaffTransitions($sellRequest->status),
        ]);
    }

    /**
     * Update an assigned sell request status within the approved staff transition rules.
     */
    public function updateStatus(Request $request, string $locale, SellRequest $sellRequest): RedirectResponse
    {
        $staff = $this->resolveAuthorizedStaff();
        $this->ensureAssignedToStaff($sellRequest, $staff);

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

        $result = DB::transaction(function () use ($sellRequest, $staff, $targetStatus, $note): string {
            $locked = SellRequest::query()->whereKey($sellRequest->id)->lockForUpdate()->first();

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
                ->route('staff.sell.request.show', ['locale' => app()->getLocale(), 'sellRequest' => $sellRequest->id])
                ->with('error', __('ui.staff_request_invalid_transition'));
        }

        return redirect()
            ->route('staff.sell.request.show', ['locale' => app()->getLocale(), 'sellRequest' => $sellRequest->id])
            ->with('success', __('ui.request_status_updated_successfully'));
    }

    /**
     * Append a timestamped internal staff note without altering the customer description.
     */
    public function storeNote(Request $request, string $locale, SellRequest $sellRequest): RedirectResponse
    {
        $staff = $this->resolveAuthorizedStaff();
        $this->ensureAssignedToStaff($sellRequest, $staff);

        $validated = $request->validate([
            'note' => ['required', 'string', 'max:500'],
        ], [
            'note.required' => __('ui.request_note_required'),
            'note.max' => __('ui.request_note_max'),
        ]);

        $note = trim($validated['note']);
        if ($note === '') {
            return redirect()
                ->route('staff.sell.request.show', ['locale' => app()->getLocale(), 'sellRequest' => $sellRequest->id])
                ->withErrors(['note' => __('ui.request_note_required')]);
        }

        $result = DB::transaction(function () use ($sellRequest, $staff, $note): bool {
            $locked = SellRequest::query()->whereKey($sellRequest->id)->lockForUpdate()->first();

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
            ->route('staff.sell.request.show', ['locale' => app()->getLocale(), 'sellRequest' => $sellRequest->id])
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
     * Enforce strict assignment ownership for staff sell request operations.
     */
    private function ensureAssignedToStaff(SellRequest $sellRequest, User $staff): void
    {
        if ($sellRequest->assigned_staff_id === null || (int) $sellRequest->assigned_staff_id !== (int) $staff->id) {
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
