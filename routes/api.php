<?php

use App\Http\Controllers\Api\DeviceApiController;
use Illuminate\Support\Facades\Route;

Route::post('/v1/device/register', [DeviceApiController::class, 'register']);
Route::get('/v1/firmware/download', [DeviceApiController::class, 'downloadFirmware']);

Route::prefix('v1/device')->middleware('device.auth')->group(function () {
    Route::get('/poll', [DeviceApiController::class, 'poll']);
    Route::post('/request-code', [DeviceApiController::class, 'requestCode']);
    Route::post('/send', [DeviceApiController::class, 'send']);
    Route::post('/ack', [DeviceApiController::class, 'ack']);
    Route::post('/settings', [DeviceApiController::class, 'syncSettings']);
    Route::post('/unclaim', [DeviceApiController::class, 'unclaim']);
});
