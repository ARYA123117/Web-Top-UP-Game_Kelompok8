<?php

use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

// Otomatis berawalan /api  ->  /api/webhooks/midtrans  dan  /api/webhooks/digiflazz
Route::post('/webhooks/midtrans', [WebhookController::class, 'midtrans'])->name('webhooks.midtrans');
Route::post('/webhooks/digiflazz', [WebhookController::class, 'digiflazz'])->name('webhooks.digiflazz');
