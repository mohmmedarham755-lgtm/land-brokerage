<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Commission;
use App\Models\Expense;
use App\Models\Inquiry;
use App\Models\Payment;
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

        // Financial summaries
        $totalReceivedPayments = Payment::where('status', 'paid')->sum('amount');
        $pendingPayments = Payment::where('status', 'pending')->sum('amount');
        $cancelledPayments = Payment::where('status', 'cancelled')->sum('amount');

        $totalCommissions = Commission::sum('amount');
        $paidCommissions = Commission::where('status', 'paid')->sum('amount');
        $unpaidCommissions = Commission::where('status', '!=', 'paid')->sum('amount');

        $totalExpenses = Expense::sum('amount');

        $netFinancialSummary = $totalReceivedPayments - $totalExpenses - $paidCommissions;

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
            'totalReceivedPayments' => $totalReceivedPayments,
            'pendingPayments' => $pendingPayments,
            'cancelledPayments' => $cancelledPayments,
            'totalCommissions' => $totalCommissions,
            'paidCommissions' => $paidCommissions,
            'unpaidCommissions' => $unpaidCommissions,
            'totalExpenses' => $totalExpenses,
            'netFinancialSummary' => $netFinancialSummary,
            'recentProperties' => $recentProperties,
            'recentCustomers' => $recentCustomers,
            'recentInquiries' => $recentInquiries,
        ]);
    }
}
