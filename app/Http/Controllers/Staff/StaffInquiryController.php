<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\InquiryAssignment;
use App\Services\EmailNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StaffInquiryController extends Controller
{
    public function index()
    {
        // Only staff can access this route (enforced by role:staff middleware)
        $user = Auth::user();

        // Display only inquiries assigned to the logged-in staff member
        $inquiries = Inquiry::whereHas('assignedStaff', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })
            ->with(['customerProfile', 'property'])
            ->latest('created_at')
            ->paginate(20);

        return view('staff.inquiries.index', [
            'inquiries' => $inquiries,
            'staffName' => $user->name,
        ]);
    }

    public function assign(Request $request, Inquiry $inquiry)
    {
        // Only admins can assign inquiries
        $user = Auth::user();

        if (! $user->isAdmin()) {
            abort(403, 'Unauthorized access.');
        }

        // Validate that the staff member exists
        $staffId = $request->filled('staff_id') ? $request->staff_id : null;

        if (! $staffId || ! User::where('id', $staffId)->where('role', 'staff')->exists()) {
            return back()
                ->with('error', 'Invalid staff member selected.')
                ->withInput();
        }

        // If inquiry is already assigned to another staff member, remove old assignment first
        $existingAssignment = InquiryAssignment::where('inquiry_id', $inquiry->id)
            ->where('unassigned_at', null)
            ->first();

        if ($existingAssignment) {
            // Reassign: unassign from current staff, assign to new staff
            $existingAssignment->unassigned_at = now();
            $existingAssignment->save();
        }

        // Create new assignment
        InquiryAssignment::create([
            'inquiry_id' => $inquiry->id,
            'staff_id' => $staffId,
            'assigned_by' => $user->id,
            'assigned_at' => now(),
        ]);

        return back()
            ->with('success', 'Inquiry assigned to staff member successfully.');
    }

    public function unassign(Request $request, Inquiry $inquiry)
    {
        // Only admins can unassign inquiries
        $user = Auth::user();

        if (! $user->isAdmin()) {
            abort(403, 'Unauthorized access.');
        }

        // Find the active assignment and mark it as unassigned
        $assignment = InquiryAssignment::where('inquiry_id', $inquiry->id)
            ->where('unassigned_at', null)
            ->first();

        if ($assignment) {
            $assignment->unassigned_at = now();
            $assignment->save();

            return back()
                ->with('success', 'Inquiry unassigned successfully.');
        }

        return back()
            ->with('error', 'This inquiry is not currently assigned to any staff member.');
    }

    public function status(Request $request, Inquiry $inquiry)
    {
        // Only staff can update status of their assigned inquiries
        $user = Auth::user();

        if (! $user->isStaff()) {
            abort(403, 'Unauthorized access.');
        }

        // Verify this inquiry is assigned to the current staff member
        if (! $inquiry->assignedStaff->contains($user)) {
            abort(403, 'This inquiry is not assigned to you.');
        }

        // Validate status against the InquiryStatus enum
        $status = $request->filled('status') ? $request->status : null;
        $validStatuses = array_column(InquiryStatus::cases(), 'value');

        if (! $status || ! in_array($status, $validStatuses)) {
            return back()
                ->with('error', 'Invalid status value. Valid statuses: '.implode(', ', $validStatuses));
        }

        // Set converted_at if status is 'converted'
        $inquiryData = [
            'status' => $status,
        ];

        if ($status === 'converted') {
            $inquiryData['converted_at'] = now();
        }

        // Staff can also set follow_up_at if provided
        if ($request->filled('follow_up_at')) {
            $inquiryData['follow_up_at'] = $request->follow_up_at;
        }

        $oldStatus = $inquiry->status;

        $inquiry->update($inquiryData);

        app(EmailNotificationService::class)->sendInquiryStatusUpdated($inquiry, $oldStatus);

        return back()
            ->with('success', 'Inquiry status updated successfully.');
    }
}
