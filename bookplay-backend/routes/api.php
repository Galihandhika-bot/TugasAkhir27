<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Api\PlayBookController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\MidtransPaymentController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:otp-send');
Route::post('/auth/verify-otp', [AuthController::class, 'verifyOtp'])->middleware('throttle:otp-verify');
Route::post('/auth/resend-otp', [AuthController::class, 'resendOtp'])->middleware('throttle:otp-send');
Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:otp-send');
Route::post('/auth/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:otp-verify');
Route::get('/auth/turnstile-widget', [AuthController::class, 'turnstileWidget']);
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:otp-send');
Route::post('/auth/google', [AuthController::class, 'googleLogin']);
Route::match(['get', 'post'], '/payments/midtrans/webhook', [MidtransPaymentController::class, 'webhook']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/rooms', [PlayBookController::class, 'rooms']);
    Route::get('/rooms/available', [PlayBookController::class, 'availableRooms']);
    Route::get('/room-categories', [PlayBookController::class, 'roomCategories']);
    Route::get('/room-categories/{roomCategory}', [PlayBookController::class, 'roomCategoryDetail']);
    Route::get('/fnb/categories', [PlayBookController::class, 'categories']);
    Route::get('/bundles', [PlayBookController::class, 'bundles']);
    Route::get('/operating-hours', [PlayBookController::class, 'operatingHours']);
    Route::get('/branches', [PlayBookController::class, 'branches']);
    Route::get('/branches/{branch}', [PlayBookController::class, 'branchDetail']);
    Route::get('/profile', fn (Request $request) => response()->json(['data' => $request->user()->only(['id', 'name', 'email', 'role', 'status'])]));
    Route::patch('/profile', [PlayBookController::class, 'profile']);
    Route::get('/bookings', [PlayBookController::class, 'bookings']);
    Route::post('/bookings', [PlayBookController::class, 'storeBooking']);
    Route::get('/transactions', [PlayBookController::class, 'transactions']);
    Route::get('/tickets', [PlayBookController::class, 'tickets']);
    Route::get('/tickets/{ticket}', [PlayBookController::class, 'showTicket']);
    Route::get('/bookings/{booking}/transaction', [PlayBookController::class, 'bookingTransaction']);
    Route::get('/bookings/{booking}/ticket', [PlayBookController::class, 'bookingTicket']);
    Route::post('/bookings/{booking}/cancel', [PlayBookController::class, 'cancelBooking']);
    Route::post('/bookings/{booking}/reschedule', [PlayBookController::class, 'rescheduleBooking']);
    Route::post('/payments/midtrans/snap', [MidtransPaymentController::class, 'createSnap']);
    Route::get('/payments/midtrans/status/{transactionId}', [MidtransPaymentController::class, 'status']);
    Route::get('/user', function (Request $request) {
    return $request->user();
    });
});

Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->name('api.admin.')->group(function () {
    Route::get('/rooms', [AdminController::class, 'rooms'])->name('rooms');
    Route::post('/rooms', [AdminController::class, 'storeRoom'])->name('rooms.store');
    Route::put('/rooms/{room}', [AdminController::class, 'updateRoom'])->name('rooms.update');
    Route::delete('/rooms/{room}', [AdminController::class, 'deleteRoom'])->name('rooms.destroy');

    Route::get('/room-categories', [AdminController::class, 'roomCategories'])->name('room-categories');
    Route::post('/room-categories', [AdminController::class, 'storeRoomCategory'])->name('room-categories.store');
    Route::put('/room-categories/{roomCategory}', [AdminController::class, 'updateRoomCategory'])->name('room-categories.update');
    Route::delete('/room-categories/{roomCategory}', [AdminController::class, 'deleteRoomCategory'])->name('room-categories.destroy');

    Route::get('/room-categories/{roomCategory}/facilities', [AdminController::class, 'roomFacilities'])->name('room-categories.facilities');
    Route::post('/room-categories/{roomCategory}/facilities', [AdminController::class, 'storeRoomFacility'])->name('room-categories.facilities.store');
    Route::put('/room-categories/{roomCategory}/facilities/{roomFacility}', [AdminController::class, 'updateRoomFacility'])->name('room-categories.facilities.update');
    Route::delete('/room-categories/{roomCategory}/facilities/{roomFacility}', [AdminController::class, 'deleteRoomFacility'])->name('room-categories.facilities.destroy');
    Route::post('/room-categories/{roomCategory}/facilities/reorder', [AdminController::class, 'reorderRoomFacilities'])->name('room-categories.facilities.reorder');

    Route::get('/fnb/categories', [AdminController::class, 'fnbCategories'])->name('fnb.categories');
    Route::post('/fnb/categories', [AdminController::class, 'storeFnbCategory'])->name('fnb.categories.store');
    Route::delete('/fnb/categories/{category}', [AdminController::class, 'deleteFnbCategory'])->name('fnb.categories.destroy');

    Route::get('/fnb/items', [AdminController::class, 'fnbItems'])->name('fnb.items');
    Route::post('/fnb/items', [AdminController::class, 'storeFnbItem'])->name('fnb.items.store');
    Route::put('/fnb/items/{item}', [AdminController::class, 'updateFnbItem'])->name('fnb.items.update');
    Route::delete('/fnb/items/{item}', [AdminController::class, 'deleteFnbItem'])->name('fnb.items.destroy');

    Route::get('/bundles', [AdminController::class, 'bundles'])->name('bundles');
    Route::post('/bundles', [AdminController::class, 'storeBundle'])->name('bundles.store');
    Route::delete('/bundles/{bundle}', [AdminController::class, 'deleteBundle'])->name('bundles.destroy');

    Route::get('/operating-hours', [AdminController::class, 'operatingHours'])->name('operating-hours');
    Route::put('/operating-hours/{operatingHour}', [AdminController::class, 'updateOperatingHour'])->name('operating-hours.update');

    Route::get('/bookings', [AdminController::class, 'bookings'])->name('bookings');
    Route::get('/users', [AdminController::class, 'users'])->name('users');
});
