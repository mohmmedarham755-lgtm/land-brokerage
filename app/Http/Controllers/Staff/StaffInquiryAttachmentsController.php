<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\InquiryAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class StaffInquiryAttachmentsController extends Controller
{
    /**
     * Display a listing of attachments for an inquiry (staff only for assigned inquiries).
     */
    public function index(Inquiry $inquiry): View
    {
        // Only staff can access this route (enforced by role:staff middleware)
        $user = Auth::user();

        if (! $user->isStaff()) {
            abort(403, 'Unauthorized access.');
        }

        // Staff can only view attachments for their assigned inquiries
        if (! $inquiry->assignedStaff->contains($user)) {
            abort(403, 'This inquiry is not assigned to you.');
        }

        $attachments = $inquiry->attachments()->latest('created_at')->paginate(20);

        return view('staff.inquiries.attachments.index', [
            'inquiry' => $inquiry,
            'attachments' => $attachments,
            'staffName' => $user->name,
        ]);
    }

    /**
     * Generate a temporary signed download URL for an attachment (staff only).
     */
    public function download(Inquiry $inquiry, InquiryAttachment $attachment, Request $request)
    {
        // Only staff can download attachments (enforced by role:staff middleware)
        $user = Auth::user();

        if (! $user->isStaff()) {
            abort(403, 'Unauthorized access.');
        }

        // Staff can only download attachments for assigned inquiries
        if (! $inquiry->assignedStaff->contains($user)) {
            abort(403, 'This inquiry is not assigned to you.');
        }

        // Generate a temporary signed URL that expires in 5 minutes
        // Never expose physical file paths - use Storage::temporaryUrl()
        return Storage::disk('private')->temporaryUrl(
            $attachment->path,
            now()->addMinutes(5),
            ['download' => $attachment->original_name]
        );
    }
}
