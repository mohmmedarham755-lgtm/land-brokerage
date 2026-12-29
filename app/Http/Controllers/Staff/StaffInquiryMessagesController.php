<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\InquiryMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StaffInquiryMessagesController extends Controller
{
    /**
     * Display all replies for an inquiry (staff only for assigned inquiries).
     */
    public function index(Inquiry $inquiry): \Illuminate\View\View
    {
        // Only staff can access this route (enforced by role:staff middleware)
        $user = Auth::user();

        if (! $user->isStaff()) {
            abort(403, 'Unauthorized access.');
        }

        // Staff can only view replies for their assigned inquiries
        if (! $inquiry->assignedStaff->contains($user)) {
            abort(403, 'This inquiry is not assigned to you.');
        }

        // Staff can view replies for their assigned inquiries
        $messages = $inquiry->messages()->latest('created_at')->paginate(20);

        return view('staff.inquiries.replies.index', [
            'inquiry' => $inquiry,
            'messages' => $messages,
            'staffName' => $user->name,
        ]);
    }
}