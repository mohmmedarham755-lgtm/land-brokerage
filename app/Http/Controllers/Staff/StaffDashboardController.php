<?php

namespace App\Http\Controllers\Staff;

use App\Enums\SiteVisitStatus;
use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\SiteVisit;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class StaffDashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        if (! $user || ! $user->isStaff()) {
            abort(403, __('ui.unauthorized_access'));
        }

        $staffId = $user->id;

        $myProperties = Property::query()
            ->where('assigned_staff_id', $staffId)
            ->with(['category:id,name'])
            ->latest('created_at')
            ->take(5)
            ->get();

        $assignedPropertyCount = Property::query()
            ->where('assigned_staff_id', $staffId)
            ->count();

        $assignedInquiryCount = Inquiry::query()
            ->whereHas('assignments', function ($query) use ($staffId): void {
                $query->where('staff_id', $staffId)
                    ->whereNull('unassigned_at');
            })
            ->count();

        $visitStats = SiteVisit::query()
            ->where('assigned_staff_id', $staffId)
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as pending', [SiteVisitStatus::Requested->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as confirmed', [SiteVisitStatus::Confirmed->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as completed', [SiteVisitStatus::Completed->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as no_show', [SiteVisitStatus::NoShow->value])
            ->first();

        $upcomingVisits = SiteVisit::query()
            ->where('assigned_staff_id', $staffId)
            ->whereIn('status', [SiteVisitStatus::Requested->value, SiteVisitStatus::Confirmed->value])
            ->where('requested_at', '>=', now())
            ->with([
                'property:id,reference_number,title,city_id',
                'property.city:id,name',
                'customerProfile:id,user_id,phone',
                'customerProfile.user:id,name',
            ])
            ->orderBy('requested_at')
            ->take(5)
            ->get();

        return view('staff.dashboard', [
            'assignedPropertyCount' => $assignedPropertyCount,
            'assignedInquiryCount' => $assignedInquiryCount,
            'myProperties' => $myProperties,
            'visitStats' => [
                'total' => (int) ($visitStats?->total ?? 0),
                'pending' => (int) ($visitStats?->pending ?? 0),
                'confirmed' => (int) ($visitStats?->confirmed ?? 0),
                'completed' => (int) ($visitStats?->completed ?? 0),
                'no_show' => (int) ($visitStats?->no_show ?? 0),
            ],
            'upcomingVisits' => $upcomingVisits,
        ]);
    }
}
