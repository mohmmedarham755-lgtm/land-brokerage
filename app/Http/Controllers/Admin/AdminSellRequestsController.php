<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminRequestFilterRequest;
use App\Models\SellRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminSellRequestsController extends Controller
{
    /**
     * Display a paginated, filterable list of all customer sell requests.
     */
    public function index(AdminRequestFilterRequest $request): View
    {
        $this->authorizeAdminRequestManagement();
        $filters = $request->validated();

        $query = SellRequest::query()
            ->with([
                'customerProfile:id,user_id,phone',
                'customerProfile.user:id,name,email',
                'city:id,name,district_id',
                'city.district:id,name',
                'assignedStaff:id,name,email',
                'verifier:id,name,email',
            ]);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['verification_status'])) {
            $query->where('verification_status', $filters['verification_status']);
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
                $q->where('owner_name', 'like', $like)
                    ->orWhere('contact_phone', 'like', $like)
                    ->orWhere('contact_email', 'like', $like)
                    ->orWhere('property_address', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhereHas('assignedStaff', function ($staffQuery) use ($like): void {
                        $staffQuery->where('name', 'like', $like);
                    });
            });
        }

        $sellRequests = $query
            ->latest('created_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $summaryCounts = SellRequest::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as new_count', [RequestStatus::New->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as reviewing', [RequestStatus::Reviewing->value])
            ->selectRaw('SUM(CASE WHEN verification_status = ? THEN 1 ELSE 0 END) as pending_verification', [VerificationStatus::Pending->value])
            ->selectRaw('SUM(CASE WHEN verification_status = ? THEN 1 ELSE 0 END) as verified', [VerificationStatus::Verified->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as rejected', [RequestStatus::Rejected->value])
            ->first();

        return view('admin.sell-requests.index', [
            'sellRequests' => $sellRequests,
            'statuses' => RequestStatus::cases(),
            'verificationStatuses' => VerificationStatus::cases(),
            'staffMembers' => $this->eligibleStaffQuery()->get(),
            'filters' => $filters,
            'summaryCounts' => [
                'total' => (int) ($summaryCounts?->total ?? 0),
                'new' => (int) ($summaryCounts?->new_count ?? 0),
                'reviewing' => (int) ($summaryCounts?->reviewing ?? 0),
                'pending_verification' => (int) ($summaryCounts?->pending_verification ?? 0),
                'verified' => (int) ($summaryCounts?->verified ?? 0),
                'rejected' => (int) ($summaryCounts?->rejected ?? 0),
            ],
        ]);
    }

    /**
     * Display complete details and admin controls for a single sell request.
     */
    public function show(string $locale, SellRequest $sellRequest): View
    {
        $this->authorizeAdminRequestManagement();

        $sellRequest->load([
            'customerProfile.user:id,name,email',
            'city.district.province',
            'assignedStaff:id,name,email',
            'verifier:id,name,email',
        ]);

        return view('admin.sell-requests.show', [
            'sellRequest' => $sellRequest,
            'staffMembers' => $this->eligibleStaffQuery()->get(),
            'allowedTransitions' => $sellRequest->status->allowedTransitions(),
            'allowedVerificationTransitions' => $sellRequest->verification_status->allowedTransitions(),
        ]);
    }

    /**
     * Transition a sell request status according to RequestStatus::allowedTransitions().
     */
    public function updateStatus(Request $request, string $locale, SellRequest $sellRequest): RedirectResponse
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

        $updated = DB::transaction(function () use ($sellRequest, $admin, $targetStatus, $note): bool {
            $locked = SellRequest::query()->whereKey($sellRequest->id)->lockForUpdate()->first();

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
                ->route('admin.sell.request.show', ['locale' => app()->getLocale(), 'sellRequest' => $sellRequest->id])
                ->with('error', __('ui.request_invalid_transition'));
        }

        return redirect()
            ->route('admin.sell.request.show', ['locale' => app()->getLocale(), 'sellRequest' => $sellRequest->id])
            ->with('success', __('ui.request_status_updated_successfully'));
    }

    /**
     * Admin-only verification status update for a sell request, recording verified_by atomically.
     */
    public function verify(Request $request, string $locale, SellRequest $sellRequest): RedirectResponse
    {
        $admin = $this->authorizeAdminRequestManagement();

        $validated = $request->validate([
            'verification_status' => ['required', 'string', Rule::enum(VerificationStatus::class)],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'verification_status.required' => __('ui.request_invalid_verification_transition'),
            'verification_status.enum' => __('ui.request_invalid_verification_transition'),
            'note.max' => __('ui.request_note_max'),
        ]);

        $targetVerification = VerificationStatus::from($validated['verification_status']);
        $note = trim((string) ($validated['note'] ?? ''));

        $updated = DB::transaction(function () use ($sellRequest, $admin, $targetVerification, $note): bool {
            $locked = SellRequest::query()->whereKey($sellRequest->id)->lockForUpdate()->first();

            if (! $locked || ! $locked->verification_status->canTransitionTo($targetVerification)) {
                return false;
            }

            $locked->verification_status = $targetVerification;
            $locked->verified_by = $admin->id;

            $auditNote = $note !== '' ? $note : 'Verification updated to '.$targetVerification->value.'.';
            $locked->internal_notes = $this->appendInternalNote(
                $locked->internal_notes,
                $admin,
                'Verification: '.$targetVerification->value,
                $auditNote,
            );

            $locked->save();

            return true;
        });

        if (! $updated) {
            return redirect()
                ->route('admin.sell.request.show', ['locale' => app()->getLocale(), 'sellRequest' => $sellRequest->id])
                ->with('error', __('ui.request_invalid_verification_transition'));
        }

        return redirect()
            ->route('admin.sell.request.show', ['locale' => app()->getLocale(), 'sellRequest' => $sellRequest->id])
            ->with('success', __('ui.request_verification_updated_successfully'));
    }

    /**
     * Assign or unassign an eligible active staff member to a non-terminal sell request.
     */
    public function assign(Request $request, string $locale, SellRequest $sellRequest): RedirectResponse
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

        $updated = DB::transaction(function () use ($sellRequest, $validated): bool {
            $locked = SellRequest::query()->whereKey($sellRequest->id)->lockForUpdate()->first();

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
                ->route('admin.sell.request.show', ['locale' => app()->getLocale(), 'sellRequest' => $sellRequest->id])
                ->with('error', __('ui.request_cannot_assign_terminal'));
        }

        $message = isset($validated['assigned_staff_id'])
            ? __('ui.request_staff_assigned_successfully')
            : __('ui.request_staff_unassigned_successfully');

        return redirect()
            ->route('admin.sell.request.show', ['locale' => app()->getLocale(), 'sellRequest' => $sellRequest->id])
            ->with('success', $message);
    }

    /**
     * Append a timestamped internal note without altering the customer description.
     */
    public function storeNote(Request $request, string $locale, SellRequest $sellRequest): RedirectResponse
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
                ->route('admin.sell.request.show', ['locale' => app()->getLocale(), 'sellRequest' => $sellRequest->id])
                ->withErrors(['note' => __('ui.request_note_required')]);
        }

        DB::transaction(function () use ($sellRequest, $admin, $note): void {
            $locked = SellRequest::query()->whereKey($sellRequest->id)->lockForUpdate()->firstOrFail();
            $locked->internal_notes = $this->appendInternalNote($locked->internal_notes, $admin, 'Note', $note);
            $locked->save();
        });

        return redirect()
            ->route('admin.sell.request.show', ['locale' => app()->getLocale(), 'sellRequest' => $sellRequest->id])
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
