<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\Property;

class StaffDashboardController extends Controller
{
    public function index()
    {
        // Staff can only see their assigned properties and inquiries
        $myProperties = Property::whereNotNull('assigned_staff_id')
            ->where('assigned_staff_id', auth()->id())
            ->latest('created_at')
            ->take(5)
            ->get();

        $myInquiries = Inquiry::whereNotNull('staff_id')
            ->where('staff_id', auth()->id())
            ->latest('created_at')
            ->take(5)
            ->get();

        // Staff-specific statistics
        $assignedPropertyCount = Property::whereNotNull('assigned_staff_id')
            ->where('assigned_staff_id', auth()->id())
            ->count();

        $assignedInquiryCount = Inquiry::whereNotNull('staff_id')
            ->where('staff_id', auth()->id())
            ->count();

        return view('staff.dashboard', [
            'assignedPropertyCount' => $assignedPropertyCount,
            'assignedInquiryCount' => $assignedInquiryCount,
            'myProperties' => $myProperties,
            'myInquiries' => $myInquiries,
        ]);
    }
}
