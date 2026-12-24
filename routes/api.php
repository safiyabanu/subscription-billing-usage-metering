
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\MerchantApiAuthController;
use App\Http\Controllers\Api\PlanController;
use App\Http\Controllers\Api\CustomerApiAuthController;
use App\Http\Controllers\Api\CustomerSubscriptionController;
use App\Http\Controllers\Api\UsageController;
use App\Http\Controllers\Api\MerchantDashboardController;
// Merchant API login - no authentication required
Route::post('/merchant/login', [
    MerchantApiAuthController::class,
    'login'
]);

// Protected merchant APIs
Route::middleware('auth:sanctum')->group(function () {

    Route::get('/plans', [
        PlanController::class,
        'index'
    ]);

    Route::post('/plans', [
        PlanController::class,
        'store'
    ]);

    Route::get('/plans/{id}', [
        PlanController::class,
        'show'
    ]);

    Route::put('/plans/{id}', [
        PlanController::class,
        'update'
    ]);

    Route::patch('/plans/{id}/deactivate', [
        PlanController::class,
        'deactivate'
    ]);

    Route::get(
    '/merchants/{merchantId}/dashboard',
    [MerchantDashboardController::class, 'index']
);



// Customer login - public API
Route::post('/customer/login', [
    CustomerApiAuthController::class,
    'login'
]);

// Customer protected APIs
Route::middleware('auth:sanctum')->group(function () {

    Route::get('/customer/profile', [
        CustomerApiAuthController::class,
        'profile'
    ]);

    Route::post('/customer/logout', [
        CustomerApiAuthController::class,
        'logout'
    ]);

    // Discover available plans
    Route::get('/customer/plans', [
        CustomerSubscriptionController::class,
        'availablePlans'
    ]);

    // Subscribe to a plan
    Route::post('/customer/subscriptions', [
        CustomerSubscriptionController::class,
        'subscribe'
    ]);

    // View current subscription
    Route::get('/customer/subscription', [
        CustomerSubscriptionController::class,
        'currentSubscription'
    ]);

    // Change subscription plan
    Route::patch('/customer/subscription/change-plan', [
        CustomerSubscriptionController::class,
        'changePlan'
    ]);

});

Route::post('/usage', [UsageController::class, 'store'])
    ->middleware('throttle:usage');

Route::get(
    '/customer/plans/{planId}',
    [CustomerSubscriptionController::class, 'planDetails']
);
});