<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CustomerAddressController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DeviceTokenController;
use App\Http\Controllers\Api\MapsController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\OrderLocationController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\WalletController;
use App\Http\Controllers\Api\WorkerController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // Public
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login',    [AuthController::class, 'login']);
    Route::get('/auth/google/config', [AuthController::class, 'googleConfig']);
    Route::post('/auth/google',   [AuthController::class, 'google']);
    Route::get('/maps/config',    [MapsController::class, 'config']);
    Route::get('/payments/methods', [PaymentController::class, 'methods']);
    Route::post('/payments/midtrans/webhook', [PaymentController::class, 'midtransWebhook']);
    Route::get('/categories',               [OrderController::class, 'categories']);
    Route::get('/workers',                  [WorkerController::class, 'index']);
    Route::get('/workers/{worker}',         [WorkerController::class, 'show']);
    Route::get('/workers/{worker}/reviews', [ReviewController::class, 'workerReviews']);

    // Authenticated
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout',         [AuthController::class, 'logout']);
        Route::get('/auth/profile',         [AuthController::class, 'profile']);
        Route::put('/auth/profile',         [AuthController::class, 'updateProfile']);

        Route::get('/addresses',                         [CustomerAddressController::class, 'index']);
        Route::post('/addresses',                        [CustomerAddressController::class, 'store']);
        Route::put('/addresses/{address}',               [CustomerAddressController::class, 'update']);
        Route::delete('/addresses/{address}',            [CustomerAddressController::class, 'destroy']);
        Route::post('/addresses/{address}/set-default',  [CustomerAddressController::class, 'setDefault']);

        Route::get('/orders',               [OrderController::class, 'index']);
        Route::post('/orders',              [OrderController::class, 'store']);
        Route::get('/orders/{order}',       [OrderController::class, 'show']);
        Route::post('/orders/{order}/cancel',[OrderController::class, 'cancel']);
        Route::post('/orders/{order}/complete',[OrderController::class, 'complete']);
        Route::post('/orders/{order}/payments', [PaymentController::class, 'create']);
        Route::get('/orders/{order}/payments',  [PaymentController::class, 'status']);
        Route::get('/orders/{order}/locations/latest', [OrderLocationController::class, 'latest']);
        Route::get('/orders/{order}/locations',        [OrderLocationController::class, 'history']);

        Route::get('/reviews',                     [ReviewController::class, 'index']);
        Route::post('/reviews',                    [ReviewController::class, 'store']);
        Route::post('/reviews/{review}/report',    [ReviewController::class, 'report']);

        Route::get('/transactions',                [TransactionController::class, 'index']);
        Route::get('/transactions/{transaction}',  [TransactionController::class, 'show']);

        Route::get('/wallet',                      [WalletController::class, 'show']);
        Route::post('/wallet/topups',              [WalletController::class, 'topUp']);
        Route::get('/wallet/transactions',         [WalletController::class, 'transactions']);

        Route::get('/orders/{order}/messages',     [ChatController::class, 'apiIndex']);
        Route::post('/orders/{order}/messages',    [ChatController::class, 'apiStore']);

        Route::get('/notifications',               [NotificationController::class, 'apiIndex']);
        Route::post('/device-tokens',              [DeviceTokenController::class, 'store']);
        Route::delete('/device-tokens',            [DeviceTokenController::class, 'destroy']);

        Route::prefix('maps')->group(function () {
            Route::get('/places/autocomplete', [MapsController::class, 'autocomplete']);
            Route::get('/geocode',             [MapsController::class, 'geocode']);
            Route::get('/reverse-geocode',     [MapsController::class, 'reverseGeocode']);
            Route::get('/distance',            [MapsController::class, 'distance']);
        });

        Route::prefix('worker')->group(function () {
            Route::get('/profile',                       [WorkerController::class, 'profile']);
            Route::put('/profile',                      [WorkerController::class, 'updateProfile']);
            Route::post('/verification',                [WorkerController::class, 'submitVerification']);
            Route::put('/availability',                 [WorkerController::class, 'setAvailability']);
            Route::get('/orders',                       [WorkerController::class, 'myOrders']);
            Route::get('/orders/{orderId}',             [WorkerController::class, 'showOrder']);
            Route::post('/orders/{orderId}/accept',     [WorkerController::class, 'acceptOrder']);
            Route::put('/orders/{orderId}/status',      [WorkerController::class, 'updateOrderStatus']);
            Route::post('/orders/{order}/locations',     [OrderLocationController::class, 'store']);
        });

        Route::get('/stats', [DashboardController::class, 'stats']);
    });
});
