<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\InquiryAttachment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerInquiryAttachmentsController extends Controller
{
    /**
     * Display a listing of attachments for an inquiry (customer only for own inquiries).
     */
    public function index(Inquiry $inquiry): View
    {
        // Only customers can access this route (enforced by role:customer middleware)
        $user = Auth::user();

        if (! $user->isCustomer()) {
            abort(403, 'Unauthorized access.');
        }

        // Customer can only view attachments for their own inquiries
        if ($inquiry->customerProfile->user_id !== Auth::user()->id) {
            abort(403, 'Unauthorized access.');
        }

        $attachments = $inquiry->attachments()->latest('created_at')->paginate(20);

        return view('customer.inquiries.attachments.index', [
            'inquiry' => $inquiry,
            'attachments' => $attachments,
        ]);
    }

    /**
     * Store a newly uploaded attachment for an inquiry (customer only).
     */
    public function store(Request $request, Inquiry $inquiry): RedirectResponse
    {
        // Only the customer who owns this inquiry can upload attachments
        if ($inquiry->customerProfile->user_id !== Auth::user()->id) {
            abort(403, 'Unauthorized access.');
        }

        // Validate the uploaded file
        $validated = $request->validate([
            'file' => [
                'required',
                'file',
                Rule::in('inquiry'),
                'max:5000', // 5MB max for customers
                'mimes:pdf,doc,docx,jpg,jpeg,png,txt,csv',
                'nullable',
            ],
        ]);

        // Generate a unique, unpredictable filename using UUID
        $file = $request->file('file');
        $extension = $file->getClientOriginalExtension();
        $safeFileName = Str::uuid().'.'.$extension;
        $path = $file->storeAs('inquiries', $safeFileName, 'private');

        // Create the attachment record
        $inquiry->attachments()->create([
            'customer_id' => Auth::user()->id,
            'uploaded_by' => Auth::user()->id,
            'disk' => 'private',
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
        ]);

        return back()
            ->with('success', 'Attachment uploaded successfully.')
            ->with('inquiryId', $inquiry->id);
    }

    /**
     * Generate a temporary signed download URL for an attachment (customer only).
     */
    public function download(Inquiry $inquiry, InquiryAttachment $attachment, Request $request)
    {
        // Only customers can download attachments (enforced by role:customer middleware)
        $user = Auth::user();

        if (! $user->isCustomer()) {
            abort(403, 'Unauthorized access.');
        }

        // Customer can only download attachments for their own inquiries
        if ($inquiry->customerProfile->user_id !== Auth::user()->id) {
            abort(403, 'Unauthorized access.');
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
