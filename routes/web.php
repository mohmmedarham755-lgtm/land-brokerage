<?php

use App\Http\Controllers\Admin\AdminBuyRequestsController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminExpensesController;
use App\Http\Controllers\Admin\AdminInquiryController;
use App\Http\Controllers\Admin\AdminInquiryMessagesController;
use App\Http\Controllers\Admin\AdminInquiryNotesController;
use App\Http\Controllers\Admin\AdminSellRequestsController;
use App\Http\Controllers\Admin\AdminSiteVisitsController;
use App\Http\Controllers\Admin\PropertyController as AdminPropertyController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Customer\CustomerBuyRequestsController;
use App\Http\Controllers\Customer\CustomerController;
use App\Http\Controllers\Customer\CustomerPaymentController;
use App\Http\Controllers\Customer\CustomerReplyController;
use App\Http\Controllers\Customer\CustomerSellRequestsController;
use App\Http\Controllers\Customer\CustomerSiteVisitsController;
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Frontend\SitemapController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Staff\PropertyController as StaffPropertyController;
use App\Http\Controllers\Staff\StaffBuyRequestsController;
use App\Http\Controllers\Staff\StaffCommissionsController;
use App\Http\Controllers\Staff\StaffDashboardController;
use App\Http\Controllers\Staff\StaffInquiryController;
use App\Http\Controllers\Staff\StaffInquiryMessagesController;
use App\Http\Controllers\Staff\StaffInquiryNotesController;
use App\Http\Controllers\Staff\StaffSellRequestsController;
use App\Http\Controllers\Staff\StaffSiteVisitsController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('home', ['locale' => config('app.locale')]);
})->name('root');

$localePattern = implode('|', array_keys(config('locales.supported')));

Route::get('/sitemap.xml', [SitemapController::class, '__invoke'])->name('sitemap');

Route::get('/robots.txt', function () {
    return response(file_get_contents(public_path('robots.txt')), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
})->name('robots');

Route::middleware('locale')->group(function () use ($localePattern) {
    Route::get('/{locale}/login', [LoginController::class, 'show'])->middleware('guest')->name('login')->where('locale', $localePattern);
    Route::post('/{locale}/login', [LoginController::class, 'store'])->middleware('guest')->name('login.store')->where('locale', $localePattern);
    Route::get('/{locale}/register', [RegisterController::class, 'show'])->middleware('guest')->name('register')->where('locale', $localePattern);
    Route::post('/{locale}/register', [RegisterController::class, 'store'])->middleware('guest')->name('register.store')->where('locale', $localePattern);
    Route::post('/{locale}/logout', [LogoutController::class, 'store'])->middleware('auth')->name('logout')->where('locale', $localePattern);

    Route::get('/{locale}', HomeController::class)->name('home')->where('locale', $localePattern);

    // Admin dashboard - admin only
    Route::middleware('role:admin')->get('/{locale}/admin/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard')->where('locale', $localePattern);

    // Staff dashboard - staff only
    Route::middleware('role:staff')->get('/{locale}/staff/dashboard', [StaffDashboardController::class, 'index'])->name('staff.dashboard')->where('locale', $localePattern);

    // Customer dashboard - customer only
    Route::middleware('role:customer')->get('/{locale}/customer/dashboard', [CustomerController::class, 'dashboard'])->name('customer.dashboard')->where('locale', $localePattern);

    // Customer profile management - customer only
    Route::middleware('role:customer')->get('/{locale}/customer/profile', [CustomerController::class, 'profile'])->name('customer.profile')->where('locale', $localePattern);
    Route::middleware('role:customer')->put('/{locale}/customer/profile', [CustomerController::class, 'updateProfile'])->name('customer.profile.update')->where('locale', $localePattern);

    // Customer property browsing - customer only
    Route::middleware('role:customer')->get('/{locale}/customer/properties', [CustomerController::class, 'properties'])->name('customer.properties')->where('locale', $localePattern);

    // Customer property detail - customer only
    Route::middleware('role:customer')->get('/{locale}/customer/properties/{property}', [CustomerController::class, 'propertyDetail'])->name('customer.property.detail')->where('locale', $localePattern);

    // Customer favorites - customer only
    Route::middleware('role:customer')->get('/{locale}/customer/favorites', [CustomerController::class, 'favorites'])->name('customer.favorites')->where('locale', $localePattern);
    Route::middleware('role:customer')->post('/{locale}/customer/favorites/{property}', [CustomerController::class, 'addFavorite'])->name('customer.favorite.add')->where('locale', $localePattern);
    Route::middleware('role:customer')->delete('/{locale}/customer/favorites/{property}', [CustomerController::class, 'removeFavorite'])->name('customer.favorite.remove')->where('locale', $localePattern);

    // Customer inquiry submission - customer only
    Route::middleware('role:customer')->get('/{locale}/customer/inquiries', [CustomerController::class, 'inquiries'])->name('customer.inquiries')->where('locale', $localePattern);
    Route::middleware('role:customer')->post('/{locale}/customer/inquiries', [CustomerController::class, 'storeInquiry'])->name('customer.inquiry.store')->where('locale', $localePattern);

    // Customer inquiry detail - customer only
    Route::middleware('role:customer')->get('/{locale}/customer/inquiries/{inquiry}', [CustomerController::class, 'inquiryDetail'])->name('customer.inquiry.detail')->where('locale', $localePattern);

    // Customer site visit requests - customer only
    Route::middleware('role:customer')->group(function () use ($localePattern) {
        Route::get('/{locale}/customer/site-visits', [CustomerSiteVisitsController::class, 'index'])->name('customer.site.visits.index')->where('locale', $localePattern);
        Route::post('/{locale}/customer/site-visits', [CustomerSiteVisitsController::class, 'store'])->name('customer.site.visit.store')->where('locale', $localePattern);
        Route::get('/{locale}/customer/site-visits/{siteVisit}', [CustomerSiteVisitsController::class, 'show'])->name('customer.site.visit.show')->where('locale', $localePattern)->whereNumber('siteVisit');
        Route::patch('/{locale}/customer/site-visits/{siteVisit}/cancel', [CustomerSiteVisitsController::class, 'cancel'])->name('customer.site.visit.cancel')->where('locale', $localePattern)->whereNumber('siteVisit');
    });

    // Customer reply form - customer only (own inquiries)
    Route::middleware('role:customer')->get('/{locale}/customer/inquiries/{inquiry}/replies/create', [CustomerReplyController::class, 'create'])->name('customer.inquiry.reply.create')->where('locale', $localePattern);
    Route::middleware('role:customer')->post('/{locale}/customer/inquiries/{inquiry}/replies', [CustomerReplyController::class, 'store'])->name('customer.inquiry.reply.store')->where('locale', $localePattern);

    // Admin reply index - admin only (all inquiries)
    Route::middleware('role:admin')->get('/{locale}/admin/inquiries/{inquiry}/replies', [AdminInquiryMessagesController::class, 'index'])->name('admin.inquiry.replies.index')->where('locale', $localePattern);

    // Staff reply index - staff only (assigned inquiries)
    Route::middleware('role:staff')->get('/{locale}/staff/inquiries/{inquiry}/replies', [StaffInquiryMessagesController::class, 'index'])->name('staff.inquiry.replies.index')->where('locale', $localePattern);

    // Admin property management
    Route::middleware('role:admin')->group(function () use ($localePattern) {
        Route::get('/{locale}/admin/properties', [AdminPropertyController::class, 'index'])->name('admin.properties.index')->where('locale', $localePattern);
        Route::get('/{locale}/admin/properties/create', [AdminPropertyController::class, 'create'])->name('admin.properties.create')->where('locale', $localePattern);
        Route::post('/{locale}/admin/properties', [AdminPropertyController::class, 'store'])->name('admin.properties.store')->where('locale', $localePattern);
        Route::get('/{locale}/admin/properties/{property}', [AdminPropertyController::class, 'show'])->name('admin.properties.show')->where('locale', $localePattern);
        Route::get('/{locale}/admin/properties/{property}/edit', [AdminPropertyController::class, 'edit'])->name('admin.properties.edit')->where('locale', $localePattern);
        Route::put('/{locale}/admin/properties/{property}', [AdminPropertyController::class, 'update'])->name('admin.properties.update')->where('locale', $localePattern);
        Route::post('/{locale}/admin/properties/{property}/publish', [AdminPropertyController::class, 'publish'])->name('admin.properties.publish')->where('locale', $localePattern);
        Route::post('/{locale}/admin/properties/{property}/unpublish', [AdminPropertyController::class, 'unpublish'])->name('admin.properties.unpublish')->where('locale', $localePattern);
        Route::post('/{locale}/admin/properties/{property}/approve', [AdminPropertyController::class, 'approve'])->name('admin.properties.approve')->where('locale', $localePattern);
        Route::post('/{locale}/admin/properties/{property}/archive', [AdminPropertyController::class, 'archive'])->name('admin.properties.archive')->where('locale', $localePattern);
    });

    // Admin site visit management - admin only
    Route::middleware('role:admin')->group(function () use ($localePattern) {
        Route::get('/{locale}/admin/site-visits', [AdminSiteVisitsController::class, 'index'])->name('admin.site.visits.index')->where('locale', $localePattern);
        Route::get('/{locale}/admin/site-visits/{siteVisit}', [AdminSiteVisitsController::class, 'show'])->name('admin.site.visit.show')->where('locale', $localePattern)->whereNumber('siteVisit');
        Route::patch('/{locale}/admin/site-visits/{siteVisit}/approve', [AdminSiteVisitsController::class, 'approve'])->name('admin.site.visit.approve')->where('locale', $localePattern)->whereNumber('siteVisit');
        Route::patch('/{locale}/admin/site-visits/{siteVisit}/reject', [AdminSiteVisitsController::class, 'reject'])->name('admin.site.visit.reject')->where('locale', $localePattern)->whereNumber('siteVisit');
        Route::patch('/{locale}/admin/site-visits/{siteVisit}/reschedule', [AdminSiteVisitsController::class, 'reschedule'])->name('admin.site.visit.reschedule')->where('locale', $localePattern)->whereNumber('siteVisit');
        Route::patch('/{locale}/admin/site-visits/{siteVisit}/assign', [AdminSiteVisitsController::class, 'assign'])->name('admin.site.visit.assign')->where('locale', $localePattern)->whereNumber('siteVisit');
        Route::patch('/{locale}/admin/site-visits/{siteVisit}/status', [AdminSiteVisitsController::class, 'updateStatus'])->name('admin.site.visit.status')->where('locale', $localePattern)->whereNumber('siteVisit');
        Route::patch('/{locale}/admin/site-visits/{siteVisit}/cancel', [AdminSiteVisitsController::class, 'cancel'])->name('admin.site.visit.cancel')->where('locale', $localePattern)->whereNumber('siteVisit');
    });

    // Admin inquiry management - admin only
    Route::middleware('role:admin')->get('/{locale}/admin/inquiries', [AdminInquiryController::class, 'index'])->name('admin.inquiries')->where('locale', $localePattern);

    // Admin inquiry assignment - admin only
    Route::middleware('role:admin')->post('/{locale}/admin/inquiries/{inquiry}/assign', [AdminInquiryController::class, 'assign'])->name('admin.inquiry.assign')->where('locale', $localePattern);
    Route::middleware('role:admin')->post('/{locale}/admin/inquiries/{inquiry}/unassign', [AdminInquiryController::class, 'unassign'])->name('admin.inquiry.unassign')->where('locale', $localePattern);

    // Admin inquiry status update - admin only
    Route::middleware('role:admin')->post('/{locale}/admin/inquiries/{inquiry}/status', [AdminInquiryController::class, 'status'])->name('admin.inquiry.status')->where('locale', $localePattern);

    // Admin inquiry notes - admin only
    Route::middleware('role:admin')->get('/{locale}/admin/inquiries/{inquiry}/notes', [AdminInquiryNotesController::class, 'index'])->name('admin.inquiry.notes.index')->where('locale', $localePattern);
    Route::middleware('role:admin')->post('/{locale}/admin/inquiries/{inquiry}/notes', [AdminInquiryNotesController::class, 'store'])->name('admin.inquiry.note.store')->where('locale', $localePattern);
    Route::middleware('role:admin')->delete('/{locale}/admin/inquiries/{inquiry}/notes/{note}', [AdminInquiryNotesController::class, 'destroy'])->name('admin.inquiry.note.destroy')->where('locale', $localePattern);

    // Admin expense management - admin only, finances.manage
    Route::middleware('role:admin')->group(function () use ($localePattern) {
        Route::get('/{locale}/admin/expenses', [AdminExpensesController::class, 'index'])->name('admin.expenses.index')->where('locale', $localePattern);
        Route::get('/{locale}/admin/expenses/create', [AdminExpensesController::class, 'create'])->name('admin.expenses.create')->where('locale', $localePattern);
        Route::post('/{locale}/admin/expenses', [AdminExpensesController::class, 'store'])->name('admin.expenses.store')->where('locale', $localePattern);
        Route::get('/{locale}/admin/expenses/{expense}', [AdminExpensesController::class, 'show'])->name('admin.expenses.show')->where('locale', $localePattern)->whereNumber('expense');
        Route::get('/{locale}/admin/expenses/{expense}/edit', [AdminExpensesController::class, 'edit'])->name('admin.expenses.edit')->where('locale', $localePattern)->whereNumber('expense');
        Route::put('/{locale}/admin/expenses/{expense}', [AdminExpensesController::class, 'update'])->name('admin.expenses.update')->where('locale', $localePattern)->whereNumber('expense');
    });

    // Staff inquiry notes - staff only for assigned inquiries
    Route::middleware('role:staff')->get('/{locale}/staff/inquiries/{inquiry}/notes', [StaffInquiryNotesController::class, 'index'])->name('staff.inquiry.notes.index')->where('locale', $localePattern);
    Route::middleware('role:staff')->post('/{locale}/staff/inquiries/{inquiry}/notes', [StaffInquiryNotesController::class, 'store'])->name('staff.inquiry.note.store')->where('locale', $localePattern);
    Route::middleware('role:staff')->delete('/{locale}/staff/inquiries/{inquiry}/notes/{note}', [StaffInquiryNotesController::class, 'destroy'])->name('staff.inquiry.note.destroy')->where('locale', $localePattern);

    // Staff inquiry status update - staff only for assigned inquiries
    Route::middleware('role:staff')->post('/{locale}/staff/inquiries/{inquiry}/status', [StaffInquiryController::class, 'status'])->name('staff.inquiry.status')->where('locale', $localePattern);

    // Staff property management
    Route::middleware('role:staff')->group(function () use ($localePattern) {
        Route::get('/{locale}/staff/properties', [StaffPropertyController::class, 'index'])->name('staff.properties.index')->where('locale', $localePattern);
        Route::get('/{locale}/staff/properties/create', [StaffPropertyController::class, 'create'])->name('staff.properties.create')->where('locale', $localePattern);
        Route::post('/{locale}/staff/properties', [StaffPropertyController::class, 'store'])->name('staff.properties.store')->where('locale', $localePattern);
        Route::get('/{locale}/staff/properties/{property}', [StaffPropertyController::class, 'show'])->name('staff.properties.show')->where('locale', $localePattern);
        Route::get('/{locale}/staff/properties/{property}/edit', [StaffPropertyController::class, 'edit'])->name('staff.properties.edit')->where('locale', $localePattern);
        Route::put('/{locale}/staff/properties/{property}', [StaffPropertyController::class, 'update'])->name('staff.properties.update')->where('locale', $localePattern);
        Route::post('/{locale}/staff/properties/{property}/submit-for-approval', [StaffPropertyController::class, 'submitForApproval'])->name('staff.properties.submit-for-approval')->where('locale', $localePattern);
        Route::post('/{locale}/staff/properties/{property}/publish', [StaffPropertyController::class, 'publish'])->name('staff.properties.publish')->where('locale', $localePattern);
    });

    // Staff inquiry management - staff only
    Route::middleware('role:staff')->get('/{locale}/staff/inquiries', [StaffInquiryController::class, 'index'])->name('staff.inquiries')->where('locale', $localePattern);

    // Staff site visit management - assigned visits only
    Route::middleware('role:staff')->group(function () use ($localePattern) {
        Route::get('/{locale}/staff/site-visits', [StaffSiteVisitsController::class, 'index'])->name('staff.site.visits.index')->where('locale', $localePattern);
        Route::get('/{locale}/staff/site-visits/{siteVisit}', [StaffSiteVisitsController::class, 'show'])->name('staff.site.visit.show')->where('locale', $localePattern)->whereNumber('siteVisit');
        Route::patch('/{locale}/staff/site-visits/{siteVisit}/status', [StaffSiteVisitsController::class, 'updateStatus'])->name('staff.site.visit.status')->where('locale', $localePattern)->whereNumber('siteVisit');
        Route::post('/{locale}/staff/site-visits/{siteVisit}/notes', [StaffSiteVisitsController::class, 'storeNote'])->name('staff.site.visit.notes.store')->where('locale', $localePattern)->whereNumber('siteVisit');
        Route::get('/{locale}/staff/commissions', [StaffCommissionsController::class, 'index'])->name('staff.commissions.index')->where('locale', $localePattern);
        Route::get('/{locale}/staff/commissions/{commission}', [StaffCommissionsController::class, 'show'])->name('staff.commissions.show')->where('locale', $localePattern)->whereNumber('commission');
    });

    // Customer buy and sell requests - customer only
    Route::middleware('role:customer')->group(function () use ($localePattern) {
        Route::get('/{locale}/customer/buy-requests', [CustomerBuyRequestsController::class, 'index'])->name('customer.buy.requests.index')->where('locale', $localePattern);
        Route::post('/{locale}/customer/buy-requests', [CustomerBuyRequestsController::class, 'store'])->name('customer.buy.request.store')->where('locale', $localePattern);
        Route::get('/{locale}/customer/buy-requests/{buyRequest}', [CustomerBuyRequestsController::class, 'show'])->name('customer.buy.request.show')->where('locale', $localePattern)->whereNumber('buyRequest');
        Route::patch('/{locale}/customer/buy-requests/{buyRequest}/close', [CustomerBuyRequestsController::class, 'close'])->name('customer.buy.request.close')->where('locale', $localePattern)->whereNumber('buyRequest');

        Route::get('/{locale}/customer/sell-requests', [CustomerSellRequestsController::class, 'index'])->name('customer.sell.requests.index')->where('locale', $localePattern);
        Route::post('/{locale}/customer/sell-requests', [CustomerSellRequestsController::class, 'store'])->name('customer.sell.request.store')->where('locale', $localePattern);
        Route::get('/{locale}/customer/sell-requests/{sellRequest}', [CustomerSellRequestsController::class, 'show'])->name('customer.sell.request.show')->where('locale', $localePattern)->whereNumber('sellRequest');
        Route::patch('/{locale}/customer/sell-requests/{sellRequest}/close', [CustomerSellRequestsController::class, 'close'])->name('customer.sell.request.close')->where('locale', $localePattern)->whereNumber('sellRequest');

        Route::get('/{locale}/customer/payments', [CustomerPaymentController::class, 'index'])->name('customer.payments.index')->where('locale', $localePattern);
        Route::post('/{locale}/customer/payments', [CustomerPaymentController::class, 'store'])->name('customer.payments.store')->where('locale', $localePattern);
        Route::get('/{locale}/customer/payments/{payment}', [CustomerPaymentController::class, 'show'])->name('customer.payments.show')->where('locale', $localePattern)->whereNumber('payment');
        Route::get('/{locale}/customer/payments/{payment}/receipt', [CustomerPaymentController::class, 'receipt'])->name('customer.payments.receipt')->where('locale', $localePattern)->whereNumber('payment');
    });

    // Admin buy and sell request management - admin only
    Route::middleware('role:admin')->group(function () use ($localePattern) {
        Route::get('/{locale}/admin/buy-requests', [AdminBuyRequestsController::class, 'index'])->name('admin.buy.requests.index')->where('locale', $localePattern);
        Route::get('/{locale}/admin/buy-requests/{buyRequest}', [AdminBuyRequestsController::class, 'show'])->name('admin.buy.request.show')->where('locale', $localePattern)->whereNumber('buyRequest');
        Route::patch('/{locale}/admin/buy-requests/{buyRequest}/status', [AdminBuyRequestsController::class, 'updateStatus'])->name('admin.buy.request.status')->where('locale', $localePattern)->whereNumber('buyRequest');
        Route::patch('/{locale}/admin/buy-requests/{buyRequest}/assign', [AdminBuyRequestsController::class, 'assign'])->name('admin.buy.request.assign')->where('locale', $localePattern)->whereNumber('buyRequest');
        Route::post('/{locale}/admin/buy-requests/{buyRequest}/notes', [AdminBuyRequestsController::class, 'storeNote'])->name('admin.buy.request.notes.store')->where('locale', $localePattern)->whereNumber('buyRequest');

        Route::get('/{locale}/admin/sell-requests', [AdminSellRequestsController::class, 'index'])->name('admin.sell.requests.index')->where('locale', $localePattern);
        Route::get('/{locale}/admin/sell-requests/{sellRequest}', [AdminSellRequestsController::class, 'show'])->name('admin.sell.request.show')->where('locale', $localePattern)->whereNumber('sellRequest');
        Route::patch('/{locale}/admin/sell-requests/{sellRequest}/status', [AdminSellRequestsController::class, 'updateStatus'])->name('admin.sell.request.status')->where('locale', $localePattern)->whereNumber('sellRequest');
        Route::patch('/{locale}/admin/sell-requests/{sellRequest}/verify', [AdminSellRequestsController::class, 'verify'])->name('admin.sell.request.verify')->where('locale', $localePattern)->whereNumber('sellRequest');
        Route::patch('/{locale}/admin/sell-requests/{sellRequest}/assign', [AdminSellRequestsController::class, 'assign'])->name('admin.sell.request.assign')->where('locale', $localePattern)->whereNumber('sellRequest');
        Route::post('/{locale}/admin/sell-requests/{sellRequest}/notes', [AdminSellRequestsController::class, 'storeNote'])->name('admin.sell.request.notes.store')->where('locale', $localePattern)->whereNumber('sellRequest');
    });

    // Staff buy and sell request management - assigned requests only
    Route::middleware('role:staff')->group(function () use ($localePattern) {
        Route::get('/{locale}/staff/buy-requests', [StaffBuyRequestsController::class, 'index'])->name('staff.buy.requests.index')->where('locale', $localePattern);
        Route::get('/{locale}/staff/buy-requests/{buyRequest}', [StaffBuyRequestsController::class, 'show'])->name('staff.buy.request.show')->where('locale', $localePattern)->whereNumber('buyRequest');
        Route::patch('/{locale}/staff/buy-requests/{buyRequest}/status', [StaffBuyRequestsController::class, 'updateStatus'])->name('staff.buy.request.status')->where('locale', $localePattern)->whereNumber('buyRequest');
        Route::post('/{locale}/staff/buy-requests/{buyRequest}/notes', [StaffBuyRequestsController::class, 'storeNote'])->name('staff.buy.request.notes.store')->where('locale', $localePattern)->whereNumber('buyRequest');

        Route::get('/{locale}/staff/sell-requests', [StaffSellRequestsController::class, 'index'])->name('staff.sell.requests.index')->where('locale', $localePattern);
        Route::get('/{locale}/staff/sell-requests/{sellRequest}', [StaffSellRequestsController::class, 'show'])->name('staff.sell.request.show')->where('locale', $localePattern)->whereNumber('sellRequest');
        Route::patch('/{locale}/staff/sell-requests/{sellRequest}/status', [StaffSellRequestsController::class, 'updateStatus'])->name('staff.sell.request.status')->where('locale', $localePattern)->whereNumber('sellRequest');
        Route::post('/{locale}/staff/sell-requests/{sellRequest}/notes', [StaffSellRequestsController::class, 'storeNote'])->name('staff.sell.request.notes.store')->where('locale', $localePattern)->whereNumber('sellRequest');
    });

    // Notifications - all authenticated users
    Route::middleware('auth')->group(function () use ($localePattern) {
        Route::get('/{locale}/notifications', [NotificationController::class, 'index'])->name('notifications.index')->where('locale', $localePattern);
        Route::put('/{locale}/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.mark')->where('locale', $localePattern);
        Route::put('/{locale}/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all')->where('locale', $localePattern);
        Route::get('/{locale}/notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unread-count')->where('locale', $localePattern);
    });
});
