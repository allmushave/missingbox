<?php

use App\Http\Controllers\AdminFirmwareController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\SocialAuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DevicePortalController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    Route::get('/auth/{provider}/redirect', [SocialAuthController::class, 'redirect'])
        ->whereIn('provider', ['facebook', 'line'])
        ->name('social.redirect');

    Route::get('/auth/{provider}/callback', [SocialAuthController::class, 'callback'])
        ->whereIn('provider', ['facebook', 'line'])
        ->name('social.callback');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/state', [DashboardController::class, 'state'])->name('dashboard.state');
    Route::post('/devices/claim', [DevicePortalController::class, 'claimDevice'])->name('devices.claim');
    Route::post('/devices/rename', [DevicePortalController::class, 'renameBox'])->name('devices.rename');
    Route::post('/devices/unclaim', [DevicePortalController::class, 'unclaimDevice'])->name('devices.unclaim');
    Route::post('/devices/pair-box', [DevicePortalController::class, 'pairBox'])->name('devices.pair-box');
    Route::post('/devices/unpair-box', [DevicePortalController::class, 'unpairBox'])->name('devices.unpair-box');
    Route::post('/devices/box-send', [DevicePortalController::class, 'sendFromBox'])->name('devices.box-send');
    Route::post('/devices/settings', [DevicePortalController::class, 'updateSettings'])->name('devices.settings');
    Route::post('/devices/setup-test-pair', [DevicePortalController::class, 'setupTestPair'])->name('devices.setup-test-pair');
    Route::post('/devices/rotate-token', [DevicePortalController::class, 'rotateToken'])->name('devices.rotate-token');
    Route::post('/devices/location', [DevicePortalController::class, 'updateLocation'])->name('devices.location');
    Route::post('/devices/virtual-send', [DevicePortalController::class, 'sendFromVirtual'])->name('devices.virtual-send');
    Route::post('/devices/messages/{heartMessage}/read', [DevicePortalController::class, 'markReadOnVirtual'])->name('devices.messages.read');
    Route::get('/admin/firmware', [AdminFirmwareController::class, 'index'])->name('admin.firmware.index');
    Route::post('/admin/firmware/activate', [AdminFirmwareController::class, 'activate'])->name('admin.firmware.activate');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
