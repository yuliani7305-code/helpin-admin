<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PromoController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WorkerController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $downloads = config('mobile.download');

    return view('landing', [
        'androidUrl' => $downloads['android_url'] ?? null,
        'iosUrl' => $downloads['ios_url'] ?? null,
        'apkUrl' => $downloads['apk_url'] ?? null,
        'primaryDownloadUrl' => $downloads['android_url']
            ?? $downloads['apk_url']
            ?? $downloads['ios_url']
            ?? '#download',
    ]);
})->name('landing');

// ── Guest ──────────────────────────────────────────────────────────────────
Route::middleware('guest:admin')->group(function () {
    Route::get('/login',  [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ── Admin Auth ──────────────────────────────────────────────────────────────
Route::middleware('admin.auth')->group(function () {

    // Dashboard
    Route::get('/dashboard',             [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/chart-data',  [DashboardController::class, 'chartData'])->name('dashboard.chart');

    // Users
    Route::prefix('users')->name('users.')->group(function () {
        Route::get('/',               [UserController::class, 'index'])->name('index');
        Route::get('/export',         [UserController::class, 'export'])->name('export');
        Route::get('/{user}',         [UserController::class, 'show'])->name('show');
        Route::post('/',              [UserController::class, 'store'])->name('store');
        Route::put('/{user}',         [UserController::class, 'update'])->name('update');
        Route::delete('/{user}',      [UserController::class, 'destroy'])->name('destroy');
        Route::post('/{user}/block',  [UserController::class, 'block'])->name('block');
        Route::post('/{user}/unblock',[UserController::class, 'unblock'])->name('unblock');
    });

    // Workers
    Route::prefix('workers')->name('workers.')->group(function () {
        Route::get('/',                 [WorkerController::class, 'index'])->name('index');
        Route::get('/export',           [WorkerController::class, 'export'])->name('export');
        Route::get('/{worker}',         [WorkerController::class, 'show'])->name('show');
        Route::put('/{worker}',         [WorkerController::class, 'update'])->name('update');
        Route::post('/{worker}/verify', [WorkerController::class, 'verify'])->name('verify');
        Route::post('/{worker}/reject', [WorkerController::class, 'reject'])->name('reject');
    });

    // Orders
    Route::prefix('orders')->name('orders.')->group(function () {
        Route::get('/',                   [OrderController::class, 'index'])->name('index');
        Route::get('/export',             [OrderController::class, 'export'])->name('export');
        Route::get('/{order}',            [OrderController::class, 'show'])->name('show');
        Route::post('/{order}/status',    [OrderController::class, 'updateStatus'])->name('status');
        Route::post('/{order}/cancel',    [OrderController::class, 'cancel'])->name('cancel');
    });

    // Chats
    Route::prefix('chats')->name('chats.')->group(function () {
        Route::get('/',              [ChatController::class, 'index'])->name('index');
        Route::get('/{order}',       [ChatController::class, 'show'])->name('show');
        Route::post('/{order}',      [ChatController::class, 'store'])->name('store');
    });

    // Transactions
    Route::prefix('transactions')->name('transactions.')->group(function () {
        Route::get('/',                        [TransactionController::class, 'index'])->name('index');
        Route::get('/export',                  [TransactionController::class, 'exportCsv'])->name('exportCsv');
        Route::get('/{transaction}',           [TransactionController::class, 'show'])->name('show');
        Route::post('/{transaction}/confirm',  [TransactionController::class, 'confirm'])->name('confirm');
        Route::post('/{transaction}/refund',   [TransactionController::class, 'refund'])->name('refund');
    });

    // Finance
    Route::get('/finance-report', [FinanceController::class, 'index'])->name('finance.index');

    // Promos
    Route::prefix('promos')->name('promos.')->group(function () {
        Route::get('/',           [PromoController::class, 'index'])->name('index');
        Route::post('/',          [PromoController::class, 'store'])->name('store');
        Route::put('/{promo}',    [PromoController::class, 'update'])->name('update');
        Route::delete('/{promo}', [PromoController::class, 'destroy'])->name('destroy');
    });

    // Reviews
    Route::prefix('reviews')->name('reviews.')->group(function () {
        Route::get('/',                  [ReviewController::class, 'index'])->name('index');
        Route::post('/{review}/hide',    [ReviewController::class, 'hide'])->name('hide');
        Route::post('/{review}/restore', [ReviewController::class, 'restore'])->name('restore');
        Route::delete('/{review}',       [ReviewController::class, 'destroy'])->name('destroy');
    });

    // Notifications
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/',             [NotificationController::class, 'index'])->name('index');
        Route::post('/',            [NotificationController::class, 'store'])->name('store');
        Route::delete('/{adminNotification}', [NotificationController::class, 'destroy'])->name('destroy');
    });

    // Activity Log
    Route::prefix('activity-log')->name('activity-log.')->group(function () {
        Route::get('/',    [ActivityLogController::class, 'index'])->name('index');
        Route::delete('/', [ActivityLogController::class, 'destroy'])->name('destroy');
    });

    // Settings
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/',                          [SettingsController::class, 'index'])->name('index');
        Route::post('/general',                  [SettingsController::class, 'updateGeneral'])->name('general');
        Route::post('/fee',                      [SettingsController::class, 'updateFee'])->name('fee');
        Route::post('/categories',               [SettingsController::class, 'storeCategory'])->name('categories.store');
        Route::put('/categories/{category}',     [SettingsController::class, 'updateCategory'])->name('categories.update');
        Route::delete('/categories/{category}',  [SettingsController::class, 'destroyCategory'])->name('categories.destroy');
        Route::post('/admins',                   [SettingsController::class, 'storeAdmin'])->name('admins.store');
        Route::put('/admins/{adminUser}',        [SettingsController::class, 'updateAdmin'])->name('admins.update');
        Route::delete('/admins/{adminUser}',     [SettingsController::class, 'destroyAdmin'])->name('admins.destroy');
    });
});
