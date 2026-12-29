<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\InquiryMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminInquiryMessagesController extends Controller
{
    /**
     * Display all replies for an inquiry (admin only).
     */
    public function index(Inquiry $inquiry): \Illuminate\View\View
    {
        // Only admins can access this route (enforced by role:admin middleware)
        $user = Auth::user();

        if (! $user->isAdmin()) {
            abort(403, 'Unauthorized access.');
        }

        // Admin can view all replies for any inquiry
        $messages = $inquiry->messages()->latest('created_at')->paginate(20);

        return view('admin.inquiries.replies.index', [
            'inquiry' => $inquiry,
            'messages' => $messages,
        ]);
    }
}