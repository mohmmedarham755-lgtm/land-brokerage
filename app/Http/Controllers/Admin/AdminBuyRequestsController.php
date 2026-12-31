<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminRequestFilterRequest;
use App\Models\BuyRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminBuyRequestsController extends Controller
{
    /**
     * Display a paginated, filterable list of all customer buy requests.
     */
    public function index(AdminRequestFilterRequest $request): View
    {
        $this->authorizeAdminRequestManagement();
        $filters = $request->validated();

        $query = BuyRequest::query()
            ->with([
                'customerProfile:id,user_id,phone',
                'customerProfile.user:id,name,email',
                'preferredProvince:id,name',
                'preferredDistrict:id,name',
                'preferredCity:id,name',
                'propertyCategory:id,name',
                'assignedStaff:id,name,email',
            ]);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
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
            $query->where('created_at', '>=', $from);
        }

        if (! empty($filters['date_to'])) {
            $to = Carbon::createFromFormat('Y-m-d', $filters['date_to'], config('app.timezone'))->endOfDay();
            $query->where('created_at', '<=', $to);
        }

        if (! empty($filters['search'])) {
            $like = '%'.trim($filters['search']).'%';

            $query->where(function ($q) use ($like): void {
                $q->where('purpose', 'like', $like)
                    ->orWhere('additional_requirements', 'like', $like)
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

        $buyRequests = $query
            ->latest('created_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $summaryCounts = BuyRequest::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as new_count', [RequestStatus::New->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as reviewing', [RequestStatus::Reviewing->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as matched', [RequestStatus::Matched->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as closed', [RequestStatus::Closed->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as rejected', [RequestStatus::Rejected->value])
            ->first();

        return view('admin.buy-requests.index', [
            'buyRequests' => $buyRequests,
            'statuses' => RequestStatus::cases(),
            'staffMembers' => $this->eligibleStaffQuery()->get(),
            'filters' => $filters,
            'summaryCounts' => [
                'total' => (int) ($summaryCounts?->total ?? 0),
                'new' => (int) ($summaryCounts?->new_count ?? 0),
                'reviewing' => (int) ($summaryCounts?->reviewing ?? 0),
                'matched' => (int) ($summaryCounts?->matched ?? 0),
                'closed' => (int) ($summaryCounts?->closed ?? 0),
                'rejected' => (int) ($summaryCounts?->rejected ?? 0),
            ],
        ]);
    }

    /**
     * Display complete details and admin controls for a single buy request.
     */
    public function show(string $locale, BuyRequest $buyRequest): View
    {
        $this->authorizeAdminRequestManagement();

        $buyRequest->load([
            'customerProfile.user:id,name,email',
            'preferredProvince:id,name',
            'preferredDistrict:id,name',
            'preferredCity:id,name',
            'propertyCategory:id,name',
            'assignedStaff:id,name,email',
        ]);

        return view('admin.buy-requests.show', [
            'buyRequest' => $buyRequest,
            'staffMembers' => $this->eligibleStaffQuery()->get(),
            'allowedTransitions' => $buyRequest->status->allowedTransitions(),
        ]);
    }

    /**
     * Transition a buy request status according to RequestStatus::allowedTransitions().
     */
    public function updateStatus(Request $request, string $locale, BuyRequest $buyRequest): RedirectResponse
    {
        $admin = $this->authorizeAdminRequestManagement();

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::enum(RequestStatus::class)],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'status.required' => __('ui.request_invalid_transition'),
            'status.enum' => __('ui.request_invalid_transition'),
            'note.max' => __('ui.request_note_max'),
        ]);

        $targetStatus = RequestStatus::from($validated['status']);
        $note = trim((string) ($validated['note'] ?? ''));

        $updated = DB::transaction(function () use ($buyRequest, $admin, $targetStatus, $note): bool {
            $locked = BuyRequest::query()->whereKey($buyRequest->id)->lockForUpdate()->first();

            if (! $locked || ! $locked->status->canTransitionTo($targetStatus)) {
                return false;
            }

            $locked->status = $targetStatus;

            if ($note !== '') {
                $locked->internal_notes = $this->appendInternalNote(
                    $locked->internal_notes,
                    $admin,
                    'Status: '.$targetStatus->value,
                    $note,
                );
            }

            $locked->save();

            return true;
        });

        if (! $updated) {
            return redirect()
                ->route('admin.buy.request.show', ['locale' => app()->getLocale(), 'buyRequest' => $buyRequest->id])
                ->with('error', __('ui.request_invalid_transition'));
        }

        return redirect()
            ->route('admin.buy.request.show', ['locale' => app()->getLocale(), 'buyRequest' => $buyRequest->id])
            ->with('success', __('ui.request_status_updated_successfully'));
    }

    /**
     * Assign or unassign an eligible active staff member to a non-terminal buy request.
     */
    public function assign(Request $request, string $locale, BuyRequest $buyRequest): RedirectResponse
    {
        $this->authorizeAdminRequestManagement();

        $validated = $request->validate([
            'assigned_staff_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', UserRole::Staff->value)
                    ->whereNull('deleted_at'),
            ],
        ], [
            'assigned_staff_id.integer' => __('ui.request_staff_invalid'),
            'assigned_staff_id.exists' => __('ui.request_staff_invalid'),
        ]);

        $updated = DB::transaction(function () use ($buyRequest, $validated): bool {
            $locked = BuyRequest::query()->whereKey($buyRequest->id)->lockForUpdate()->first();

            if (! $locked || $locked->status->isTerminal()) {
                return false;
            }

            $locked->assigned_staff_id = isset($validated['assigned_staff_id'])
                ? (int) $validated['assigned_staff_id']
                : null;
            $locked->save();

            return true;
        });

        if (! $updated) {
            return redirect()
                ->route('admin.buy.request.show', ['locale' => app()->getLocale(), 'buyRequest' => $buyRequest->id])
                ->with('error', __('ui.request_cannot_assign_terminal'));
        }

        $message = isset($validated['assigned_staff_id'])
            ? __('ui.request_staff_assigned_successfully')
            : __('ui.request_staff_unassigned_successfully');

        return redirect()
            ->route('admin.buy.request.show', ['locale' => app()->getLocale(), 'buyRequest' => $buyRequest->id])
            ->with('success', $message);
    }

    /**
     * Append a timestamped internal note without altering customer requirements.
     */
    public function storeNote(Request $request, string $locale, BuyRequest $buyRequest): RedirectResponse
    {
        $admin = $this->authorizeAdminRequestManagement();

        $validated = $request->validate([
            'note' => ['required', 'string', 'max:500'],
        ], [
            'note.required' => __('ui.request_note_required'),
            'note.max' => __('ui.request_note_max'),
        ]);

        $note = trim($validated['note']);
        if ($note === '') {
            return redirect()
                ->route('admin.buy.request.show', ['locale' => app()->getLocale(), 'buyRequest' => $buyRequest->id])
                ->withErrors(['note' => __('ui.request_note_required')]);
        }

        DB::transaction(function () use ($buyRequest, $admin, $note): void {
            $locked = BuyRequest::query()->whereKey($buyRequest->id)->lockForUpdate()->firstOrFail();
            $locked->internal_notes = $this->appendInternalNote($locked->internal_notes, $admin, 'Note', $note);
            $locked->save();
        });

        return redirect()
            ->route('admin.buy.request.show', ['locale' => app()->getLocale(), 'buyRequest' => $buyRequest->id])
            ->with('success', __('ui.request_note_added_successfully'));
    }

    /**
     * Ensure the authenticated user is an admin holding requests.manage permission.
     */
    private function authorizeAdminRequestManagement(): User
    {
        $user = Auth::user();

        if (! $user || ! $user->isAdmin() || ! $user->hasPermission('requests.manage')) {
            abort(403, __('ui.unauthorized_access'));
        }

        return $user;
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
     * Append a timestamped entry to internal_notes without overwriting existing notes.
     */
    private function appendInternalNote(?string $existingNotes, User $actor, string $action, string $note): string
    {
        $timestamp = Carbon::now(config('app.timezone'))->format('Y-m-d H:i');
        $entry = "[Admin: {$actor->name} | {$action} - {$timestamp}]: {$note}";
        $trimmedExisting = trim((string) $existingNotes);

        return $trimmedExisting === ''
            ? $entry
            : $trimmedExisting."\n\n".$entry;
    }
}
