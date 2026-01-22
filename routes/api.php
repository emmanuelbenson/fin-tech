<?php

use App\Http\Controllers\WalletTransferController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\BillPaymentController;
use App\Http\Controllers\WithdrawalController;

Route::match(['get', 'post'], '/debug', function () {
    return response()->json([
        'method' => request()->method(),
        'path' => request()->path(),
        'works' => true
    ]);
});

Route::get('/ping', fn() => response()->json(['ok' => true]));


/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
| Client-facing APIs.
| Auth intentionally omitted.
*/

Route::get('/health', [HealthController::class, 'check']);


// --------------------
// Wallets
// --------------------

Route::post('/wallets', [WalletController::class, 'store']);
Route::get('/wallets', [WalletController::class, 'index']);
Route::get('/wallets/{wallet}', [WalletController::class, 'show']);

// --------------------
// Wallet Transfers
// --------------------
Route::post('/transfers', [WalletTransferController::class, 'transfer']);


// --------------------
// Bill Payments
// --------------------

Route::post(
    '/bill-payments',
    [BillPaymentController::class, 'pay']
);


// --------------------
// Withdrawals
// --------------------

Route::post(
    '/withdrawals',
    [WithdrawalController::class, 'withdraw']
);

Route::fallback(function () { return response()->json([ 'message' => 'Not Found', ], 404); });
