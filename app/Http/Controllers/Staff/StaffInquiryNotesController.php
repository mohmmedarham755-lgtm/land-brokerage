<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\InquiryNote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StaffInquiryNotesController extends Controller
{
    public function index(Inquiry $inquiry)
    {
        // Only staff can access this route (enforced by role:staff middleware)
        $user = Auth::user();

        if (! $user->isStaff()) {
            abort(403, 'Unauthorized access.');
        }

        // Verify this inquiry is assigned to the current staff member
        if (! $inquiry->assignedStaff->contains($user)) {
            abort(403, 'This inquiry is not assigned to you.');
        }

        // Load notes with author relationship
        $notes = $inquiry->notes()->with('author')->latest('created_at')->paginate(20);

        return view('staff.inquiries.notes.index', [
            'inquiry' => $inquiry,
            'notes' => $notes,
            'staffName' => $user->name,
        ]);
    }

    public function store(Request $request, Inquiry $inquiry)
    {
        // Only staff can add notes (enforced by role:staff middleware)
        $user = Auth::user();

        if (! $user->isStaff()) {
            abort(403, 'Unauthorized access.');
        }

        // Verify this inquiry is assigned to the current staff member
        if (! $inquiry->assignedStaff->contains($user)) {
            abort(403, 'This inquiry is not assigned to you.');
        }

        // Validate the note field
        $validated = $request->validate([
            'note' => ['required', 'string', 'max:1000'],
        ]);

        // Create the note with the staff member as author
        $inquiry->notes()->create([
            'note' => $validated['note'],
            'author_id' => $user->id,
        ]);

        return back()
            ->with('success', 'Inquiry note added successfully.');
    }

    public function destroy(Inquiry $inquiry, InquiryNote $note)
    {
        // Only staff can delete notes (enforced by role:staff middleware)
        $user = Auth::user();

        if (! $user->isStaff()) {
            abort(403, 'Unauthorized access.');
        }

        // Staff can only delete their own notes
        if ($note->author_id !== $user->id) {
            abort(403, 'You can only delete your own notes.');
        }

        $note->delete();

        return back()
            ->with('success', 'Inquiry note deleted successfully.');
    }
}