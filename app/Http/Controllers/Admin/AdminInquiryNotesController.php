<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\InquiryNote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminInquiryNotesController extends Controller
{
    public function index(Inquiry $inquiry)
    {
        // Only admins can access this route (enforced by role:admin middleware)
        $user = Auth::user();

        if (! $user->isAdmin()) {
            abort(403, 'Unauthorized access.');
        }

        // Load notes with author relationship
        $notes = $inquiry->notes()->with('author')->latest('created_at')->paginate(20);

        return view('admin.inquiries.notes.index', [
            'inquiry' => $inquiry,
            'notes' => $notes,
        ]);
    }

    public function store(Request $request, Inquiry $inquiry)
    {
        // Only admins can add notes (enforced by role:admin middleware)
        $user = Auth::user();

        if (! $user->isAdmin()) {
            abort(403, 'Unauthorized access.');
        }

        // Validate the note field
        $validated = $request->validate([
            'note' => ['required', 'string', 'max:1000'],
        ]);

        // Create the note with the admin as author
        $inquiry->notes()->create([
            'note' => $validated['note'],
            'author_id' => $user->id,
        ]);

        return back()
            ->with('success', 'Inquiry note added successfully.');
    }

    public function destroy(Inquiry $inquiry, InquiryNote $note)
    {
        // Only admins can delete notes (enforced by role:admin middleware)
        $user = Auth::user();

        if (! $user->isAdmin()) {
            abort(403, 'Unauthorized access.');
        }

        // Admin can delete any note
        $note->delete();

        return back()
            ->with('success', 'Inquiry note deleted successfully.');
    }
}