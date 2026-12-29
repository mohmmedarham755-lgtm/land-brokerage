<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminInquiryController;
use App\Http\Controllers\Staff\StaffInquiryController;
use App\Http\Controllers\Admin\PropertyController as AdminPropertyController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Staff\PropertyController as StaffPropertyController;
use App\Http\Controllers\Staff\StaffDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('home', ['locale' => config('app.locale')]);
})->name('root');

$localePattern = implode('|', array_keys(config('locales.supported')));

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
});
