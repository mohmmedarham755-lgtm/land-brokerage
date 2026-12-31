<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\InquiryAttachment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminInquiryAttachmentsController extends Controller
{
    /**
     * Display a listing of all attachments for an inquiry (admin only).
     */
    public function index(Inquiry $inquiry): View
    {
        // Only admins can access this route (enforced by role:admin middleware)
        $user = Auth::user();

        if (! $user->isAdmin()) {
            abort(403, 'Unauthorized access.');
        }

        $attachments = $inquiry->attachments()->latest('created_at')->paginate(20);

        return view('admin.inquiries.attachments.index', [
            'inquiry' => $inquiry,
            'attachments' => $attachments,
        ]);
    }

    /**
     * Remove the specified attachment from storage (admin only).
     */
    public function destroy(Inquiry $inquiry, InquiryAttachment $attachment): RedirectResponse
    {
        // Only admins can delete attachments (enforced by role:admin middleware)
        $user = Auth::user();

        if (! $user->isAdmin()) {
            abort(403, 'Unauthorized access.');
        }

        // Admin can delete any attachment
        $attachment->delete();

        return back()
            ->with('success', 'Attachment deleted successfully.');
    }

    /**
     * Generate a temporary signed download URL for an attachment (admin only).
     */
    public function download(Inquiry $inquiry, InquiryAttachment $attachment, Request $request)
    {
        // Only admins can download attachments (enforced by role:admin middleware)
        $user = Auth::user();

        if (! $user->isAdmin()) {
            abort(403, 'Unauthorized access.');
        }

        // Generate a temporary signed URL that expires in 5 minutes
        // Never expose physical file paths - use Storage::temporaryUrl()
        $token = $request->user()->token();

        return Storage::disk('private')->temporaryUrl(
            $attachment->path,
            now()->addMinutes(5),
            ['download' => $attachment->original_name]
        );
    }
}
