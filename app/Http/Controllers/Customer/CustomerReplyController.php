<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\InquiryMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CustomerReplyController extends Controller
{
    /**
     * Display the reply form for a customer's own inquiry.
     */
    public function create(Inquiry $inquiry): View
    {
        // Ensure only the customer who owns this inquiry can reply
        if ($inquiry->customerProfile->user_id !== Auth::user()->id) {
            abort(403, 'Unauthorized access.');
        }

        return view('customer.inquiry-detail', [
            'inquiry' => $inquiry,
            'property' => $inquiry->property,
            'showReplyForm' => true,
        ]);
    }

    /**
     * Store a customer's reply to their own inquiry.
     */
    public function store(Request $request, Inquiry $inquiry): RedirectResponse
    {
        // Ensure only the customer who owns this inquiry can reply
        if ($inquiry->customerProfile->user_id !== Auth::user()->id) {
            abort(403, 'Unauthorized access.');
        }

        // Validate the reply message
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
        ]);

        // Create the message attributed to the customer
        $inquiry->messages()->create([
            'customer_id' => Auth::user()->id,
            'message' => $validated['message'],
            'status' => 'new',
        ]);

        return back()
            ->with('success', 'Reply submitted successfully.')
            ->with('inquiryId', $inquiry->id);
    }
}