<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\User;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $totalProperties = Property::count();
        $publishedProperties = Property::where('publication_status', 'published')->count();
        $pendingApprovals = Property::where('publication_status', 'pending')->count();
        $totalCustomers = User::where('role', 'customer')->count();
        $totalInquiries = Inquiry::count();
        $pendingInquiries = Inquiry::where('status', 'pending')->count();
        $recentProperties = Property::latest('created_at')->take(5)->get();
        $recentCustomers = User::where('role', 'customer')->latest('created_at')->take(5)->get();
        $recentInquiries = Inquiry::latest('created_at')->take(5)->get();

        return view('admin.dashboard', [
            'totalProperties' => $totalProperties,
            'publishedProperties' => $publishedProperties,
            'pendingApprovals' => $pendingApprovals,
            'totalCustomers' => $totalCustomers,
            'totalInquiries' => $totalInquiries,
            'pendingInquiries' => $pendingInquiries,
            'recentProperties' => $recentProperties,
            'recentCustomers' => $recentCustomers,
            'recentInquiries' => $recentInquiries,
        ]);
    }
}
