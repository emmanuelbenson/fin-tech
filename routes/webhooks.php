<?php

use App\Http\Controllers\CryptoWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/crypto/webhook', [CryptoWebhookController::class, 'handle']);
