<?php

use App\Http\Controllers\Settings\MobileNumberController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth'])->group(function () {
    // Accounts are deactivated, never deleted (decision 3), so there is
    // deliberately no DELETE settings/profile route.
    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::inertia('settings/appearance', 'settings/appearance')->name('appearance.edit');
});

// Each limit has its own name so it does not share a counter with other limits.
Route::middleware(['auth', 'role:student,guardian'])->group(function () {
    Route::get('settings/mobile', [MobileNumberController::class, 'edit'])->name('mobile.edit');
    Route::post('settings/mobile', [MobileNumberController::class, 'store'])->middleware('throttle:3,10,mobile-code')->name('mobile.store');
    Route::post('settings/mobile/verify', [MobileNumberController::class, 'verify'])->middleware('throttle:10,10,mobile-verify')->name('mobile.verify');
    Route::patch('settings/mobile/consent', [MobileNumberController::class, 'consent'])->middleware('throttle:10,10,mobile-consent')->name('mobile.consent');
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
