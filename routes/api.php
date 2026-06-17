<?php

use App\Http\Controllers\Api\SepayWebhookController;
use Illuminate\Support\Facades\Route;

// SEPAY fires this when a bank transfer is detected. Protected by a shared
// secret token (Authorization: Apikey <token>) validated inside the controller.
Route::post('/v1/sepay/webhook', SepayWebhookController::class)
    ->middleware('throttle:60,1')
    ->name('sepay.webhook');
