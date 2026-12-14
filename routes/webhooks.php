<?php

use App\Http\Controllers\Webhooks\PaddleWebhookController;
use Illuminate\Support\Facades\Route;

// Loaded from bootstrap/app.php outside the "web" middleware group on purpose: no session, cookies,
// CSRF check or user-active check. The Paddle-Signature header is the only authentication.
Route::post('webhooks/paddle', PaddleWebhookController::class)->name('webhooks.paddle');
