<?php

use App\Http\Controllers\SwitchActiveOrgUnitController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

// Bo chon "Dang lam o" tren thanh tren cung cua /admin.
Route::post('admin/active-unit/{orgUnit}', SwitchActiveOrgUnitController::class)
    ->whereNumber('orgUnit')
    ->middleware('auth')
    ->name('active-unit.switch');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
