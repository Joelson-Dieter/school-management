<?php

use App\Http\Controllers\MpesaCallbackController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SmsCallbackController;

/*
 | Addresses Safaricom calls. The path avoids the words "mpesa" and "safaricom"
 | because Safaricom refuses addresses that contain them.
 |   /api/pay-callbacks/{secret}/validation    Paybill: should this payment be accepted?
 |   /api/pay-callbacks/{secret}/confirmation  Paybill: this payment completed
 |   /api/pay-callbacks/{secret}/express       Payment prompt (Pay now): the result
 */
Route::post('pay-callbacks/{token}/validation', [MpesaCallbackController::class, 'validation'])
    ->name('mpesa.callback.validation');

Route::post('pay-callbacks/{token}/confirmation', [MpesaCallbackController::class, 'confirmation'])
    ->name('mpesa.callback.confirmation');

Route::post('pay-callbacks/{token}/express', [MpesaCallbackController::class, 'express'])
    ->name('mpesa.callback.express');

/*
 | SMS gateway delivery reports: /api/sms-callbacks/{secret}/delivery
 */
Route::post('sms-callbacks/{token}/delivery', [SmsCallbackController::class, 'delivery'])
    ->name('sms.callback.delivery');