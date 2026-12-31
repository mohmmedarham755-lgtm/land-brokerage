<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\InquiryAssignment;
use App\Services\EmailNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminInquiryController extends Controller
{
    public function index(Request $request)
    {
        // Only admins can access this route (enforced by role:admin middleware)
        $query = Inquiry::with(['customerProfile', 'property']);

        // Filter by status if provided
        $status = $request->filled('status') ? $request->status : null;
        if ($status) {
            $query->where('status', $status);
        }

        // keyword search across inquiry fields, customer contact info, and property title
        $keyword = $request->filled('keyword') ? $request->keyword : null;
        if ($keyword) {
            $query->where(function ($q) use ($keyword) {
                $q->where('inquiries.message', 'like', '%'.$keyword.'%')
                    ->orWhere('inquiries.contact_name', 'like', '%'.$keyword.'%')
                    ->orWhere('inquiries.contact_email', 'like', '%'.$keyword.'%')
                    ->orWhere('inquiries.contact_phone', 'like', '%'.$keyword.'%')
                    ->orWhere(function ($q) use ($keyword) {
                        $q->where('properties.title', 'like', '%'.$keyword.'%')
                            ->orWhere('properties.address', 'like', '%'.$keyword.'%');
                    });
            });
        }

        // Preserve filters across pagination
        $filters = $request->only(['status', 'keyword']);

        $inquiries = $query->latest('created_at')
            ->paginate(20)
            ->withQueryString()
            ->through(function ($item) {
                // Format created_at for display
                $item->formatted_date = $item->created_at->format('M d, Y H:i');

                return $item;
            });

        return view('admin.inquiries.index', [
            'inquiries' => $inquiries,
            'statuses' => ['new', 'contacted', 'interested', 'negotiation', 'converted', 'rejected', 'closed'],
            'selectedStatus' => $status,
            'keyword' => $keyword ?? '',
            'filters' => $filters,
            'totalInquiries' => Inquiry::count(),
        ]);
    }

    public function assign(Request $request, Inquiry $inquiry)
    {
        // Only admins can assign inquiries (defense in depth: role:admin middleware on route)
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
        // Only admins can unassign inquiries (defense in depth: role:admin middleware on route)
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
        // Only admins can update inquiry status
        $user = Auth::user();

        if (! $user->isAdmin()) {
            abort(403, 'Unauthorized access.');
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

        // Admin can also set follow_up_at if provided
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
