<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Commission;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffCommissionsController extends Controller
{
    public function index(Request $request): View
    {
        $staffId = auth()->id();

        $commissions = Commission::query()
            ->where('staff_id', $staffId)
            ->with(['property:id,reference_number,title'])
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('staff.commissions.index', compact('commissions'));
    }

    public function show(string $locale, Commission $commission): View
    {
        if ((int) $commission->staff_id !== (int) auth()->id()) {
            abort(403);
        }

        $commission->load(['property:id,reference_number,title']);

        return view('staff.commissions.show', compact('commission'));
    }
}
