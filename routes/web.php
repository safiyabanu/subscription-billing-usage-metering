
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Merchant\Auth\MerchantLoginController;
use App\Http\Controllers\Api\MerchantDashboardController;

// Redirect home to merchant login
Route::get('/', function () {
    return redirect()->route('merchant.login');
});

// Merchant login
Route::get('/merchant/login', [
    MerchantLoginController::class,
    'showLoginForm'
])->name('merchant.login');

Route::post('/merchant/login', [
    MerchantLoginController::class,
    'login'
])->name('merchant.login.submit');

// Protected merchant routes
Route::middleware('auth:merchant')
    ->prefix('merchant')
    ->name('merchant.')
    ->group(function () {

        // Dashboard UI
        Route::get('/dashboard', function () {
            return view('merchant.dashboard');
        })->name('dashboard');

        // Dashboard analytics API for the logged-in merchant
        Route::get(
            '/dashboard/analytics',
            [MerchantDashboardController::class, 'index']
        )->name('dashboard.analytics');

        // Logout
        Route::post('/logout', [
            MerchantLoginController::class,
            'logout'
        ])->name('logout');

    });
