<?php

use App\Http\Controllers\Frontend\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('home', ['locale' => config('app.locale')]);
})->name('root');

Route::get('/{locale}', HomeController::class)
    ->middleware('locale')
    ->where('locale', implode('|', array_keys(config('locales.supported'))))
    ->name('home');
