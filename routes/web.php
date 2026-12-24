<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Frontend\HomeController;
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
});
