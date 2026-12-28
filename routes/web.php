<?php

use Admin\PropertyController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Frontend\HomeController;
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

    // Admin property management
    Route::middleware('role:admin')->group(function () use ($localePattern) {
        Route::get('/{locale}/admin/properties', [PropertyController::class, 'index'])->name('admin.properties.index')->where('locale', $localePattern);
        Route::get('/{locale}/admin/properties/create', [PropertyController::class, 'create'])->name('admin.properties.create')->where('locale', $localePattern);
        Route::post('/{locale}/admin/properties', [PropertyController::class, 'store'])->name('admin.properties.store')->where('locale', $localePattern);
        Route::get('/{locale}/admin/properties/{property}', [PropertyController::class, 'show'])->name('admin.properties.show')->where('locale', $localePattern);
        Route::get('/{locale}/admin/properties/{property}/edit', [PropertyController::class, 'edit'])->name('admin.properties.edit')->where('locale', $localePattern);
        Route::put('/{locale}/admin/properties/{property}', [PropertyController::class, 'update'])->name('admin.properties.update')->where('locale', $localePattern);
        Route::post('/{locale}/admin/properties/{property}/publish', [PropertyController::class, 'publish'])->name('admin.properties.publish')->where('locale', $localePattern);
        Route::post('/{locale}/admin/properties/{property}/unpublish', [PropertyController::class, 'unpublish'])->name('admin.properties.unpublish')->where('locale', $localePattern);
        Route::post('/{locale}/admin/properties/{property}/approve', [PropertyController::class, 'approve'])->name('admin.properties.approve')->where('locale', $localePattern);
        Route::post('/{locale}/admin/properties/{property}/archive', [PropertyController::class, 'archive'])->name('admin.properties.archive')->where('locale', $localePattern);
    });

    // Staff property management
    Route::middleware('role:staff')->group(function () use ($localePattern) {
        Route::get('/{locale}/staff/properties', [Staff\PropertyController::class, 'index'])->name('staff.properties.index')->where('locale', $localePattern);
        Route::get('/{locale}/staff/properties/create', [Staff\PropertyController::class, 'create'])->name('staff.properties.create')->where('locale', $localePattern);
        Route::post('/{locale}/staff/properties', [Staff\PropertyController::class, 'store'])->name('staff.properties.store')->where('locale', $localePattern);
        Route::get('/{locale}/staff/properties/{property}', [Staff\PropertyController::class, 'show'])->name('staff.properties.show')->where('locale', $localePattern);
        Route::get('/{locale}/staff/properties/{property}/edit', [Staff\PropertyController::class, 'edit'])->name('staff.properties.edit')->where('locale', $localePattern);
        Route::put('/{locale}/staff/properties/{property}', [Staff\PropertyController::class, 'update'])->name('staff.properties.update')->where('locale', $localePattern);
        Route::post('/{locale}/staff/properties/{property}/submit-for-approval', [Staff\PropertyController::class, 'submitForApproval'])->name('staff.properties.submit-for-approval')->where('locale', $localePattern);
        Route::post('/{locale}/staff/properties/{property}/publish', [Staff\PropertyController::class, 'publish'])->name('staff.properties.publish')->where('locale', $localePattern);
    });
});
