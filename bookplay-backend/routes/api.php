<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Api\PlayBookController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AdminAuthController;
use App\Http\Controllers\Admin\CheckInController;
use App\Http\Controllers\Admin\TicketController;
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
Route::get('/app-settings', [PlayBookController::class, 'appSettings']);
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
    Route::get('/closures', [PlayBookController::class, 'closures']);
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

Route::prefix('admin/auth')->name('api.admin.auth.')->group(function () {
    Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:admin-login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/two-factor', [AdminAuthController::class, 'twoFactor'])->middleware('throttle:admin-2fa');
        Route::post('/recovery', [AdminAuthController::class, 'recovery'])->middleware('throttle:admin-2fa');
        Route::get('/setup', [AdminAuthController::class, 'setupShow']);
        Route::post('/setup', [AdminAuthController::class, 'setupConfirm']);
        Route::post('/logout', [AdminAuthController::class, 'logout']);
        Route::post('/logout-all', [AdminAuthController::class, 'logoutAll']);
    });
});

Route::middleware(['auth:sanctum', 'admin', 'admin.2fa', 'api.branch.scope'])->prefix('admin')->name('api.admin.')->group(function () {
    Route::get('/rooms', [AdminController::class, 'rooms'])->name('rooms');
    Route::get('/rooms/{room}', [AdminController::class, 'room'])->name('rooms.show');
    Route::post('/rooms', [AdminController::class, 'storeRoom'])->name('rooms.store');
    Route::put('/rooms/{room}', [AdminController::class, 'updateRoom'])->name('rooms.update');
    Route::delete('/rooms/{room}', [AdminController::class, 'deleteRoom'])->name('rooms.destroy');
    Route::post('/rooms/{room}/photos', [AdminController::class, 'storeRoomPhotos'])->name('rooms.photos.store');
    Route::post('/rooms/{room}/photos/{photo}/cover', [AdminController::class, 'setRoomPhotoCover'])->name('rooms.photos.cover');
    Route::post('/rooms/{room}/photos/{photo}/move', [AdminController::class, 'moveRoomPhoto'])->name('rooms.photos.move');
    Route::delete('/rooms/{room}/photos/{photo}', [AdminController::class, 'deleteRoomPhoto'])->name('rooms.photos.destroy');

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
    Route::put('/fnb/categories/{category}', [AdminController::class, 'updateFnbCategory'])->name('fnb.categories.update');
    Route::delete('/fnb/categories/{category}', [AdminController::class, 'deleteFnbCategory'])->name('fnb.categories.destroy');

    Route::get('/fnb/items', [AdminController::class, 'fnbItems'])->name('fnb.items');
    Route::get('/fnb/items/{item}', [AdminController::class, 'fnbItem'])->name('fnb.items.show');
    Route::post('/fnb/items', [AdminController::class, 'storeFnbItem'])->name('fnb.items.store');
    Route::put('/fnb/items/{item}', [AdminController::class, 'updateFnbItem'])->name('fnb.items.update');
    Route::delete('/fnb/items/{item}', [AdminController::class, 'deleteFnbItem'])->name('fnb.items.destroy');

    Route::get('/bundles', [AdminController::class, 'bundles'])->name('bundles');
    Route::post('/bundles', [AdminController::class, 'storeBundle'])->name('bundles.store');
    Route::get('/bundles/{bundle}', [AdminController::class, 'bundle'])->name('bundles.show');
    Route::put('/bundles/{bundle}', [AdminController::class, 'updateBundle'])->name('bundles.update');
    Route::delete('/bundles/{bundle}', [AdminController::class, 'deleteBundle'])->name('bundles.destroy');

    Route::get('/activity-logs', [AdminController::class, 'activityLogs'])->name('activity-logs');

    Route::get('/reports', [AdminController::class, 'reports'])->name('reports');
    Route::get('/reports/export-csv', [AdminController::class, 'exportReportCsv'])->name('reports.export-csv');
    Route::get('/reports/export-pdf', [AdminController::class, 'exportReportPdf'])->name('reports.export-pdf');

    Route::get('/operating-hours', [AdminController::class, 'operatingHours'])->name('operating-hours');
    Route::post('/operating-hours', [AdminController::class, 'storeOperatingHour'])->name('operating-hours.store');
    Route::put('/operating-hours/{operatingHour}', [AdminController::class, 'updateOperatingHour'])->name('operating-hours.update');
    Route::delete('/operating-hours/{operatingHour}', [AdminController::class, 'deleteOperatingHour'])->name('operating-hours.destroy');

    Route::get('/bookings', [AdminController::class, 'bookings'])->name('bookings');
    Route::post('/bookings', [AdminController::class, 'storeWalkInBooking'])->name('bookings.store-walkin');
    Route::get('/branches', [AdminController::class, 'adminBranches'])->name('branches');
    Route::post('/branches', [AdminController::class, 'storeBranch'])->name('branches.store');
    Route::get('/branches/{branch}', [AdminController::class, 'adminBranch'])->name('branches.show');
    Route::put('/branches/{branch}', [AdminController::class, 'updateBranch'])->name('branches.update');
    Route::delete('/branches/{branch}', [AdminController::class, 'deleteBranch'])->name('branches.destroy');
    Route::post('/branches/{branch}/test-email', [AdminController::class, 'testEmailBranch'])->name('branches.test-email');
    Route::post('/branch/switch', [AdminController::class, 'switchBranch'])->name('branch.switch');

    Route::get('/staff', [AdminController::class, 'staff'])->name('staff');
    Route::post('/staff', [AdminController::class, 'storeStaff'])->name('staff.store');
    Route::patch('/staff/{user}', [AdminController::class, 'updateStaff'])->name('staff.update');
    Route::post('/staff/{user}/reset-two-factor', [AdminController::class, 'resetStaffTwoFactor'])->name('staff.reset-two-factor');

    Route::get('/users', [AdminController::class, 'users'])->name('users');
    Route::get('/users/{user}', [AdminController::class, 'user'])->name('users.show');
    Route::patch('/users/{user}/role', [AdminController::class, 'updateUserRole'])->name('users.role');
    Route::patch('/users/{user}/status', [AdminController::class, 'updateUserStatus'])->name('users.status');
    Route::delete('/users/{user}', [AdminController::class, 'deleteUser'])->name('users.destroy');
    Route::get('/dashboard/summary', [AdminController::class, 'dashboardSummary'])->name('dashboard.summary');

    Route::get('/bookings/{booking}', [AdminController::class, 'booking'])->name('bookings.show');
    Route::patch('/bookings/{booking}/status', [AdminController::class, 'updateBookingStatus'])->name('bookings.status');
    Route::patch('/bookings/{booking}/payment', [AdminController::class, 'updateBookingPayment'])->name('bookings.payment');
    Route::post('/bookings/{booking}/cancel', [AdminController::class, 'cancelBooking'])->name('bookings.cancel');
    Route::post('/bookings/{booking}/resend-receipt', [AdminController::class, 'resendBookingReceipt'])->name('bookings.resend-receipt');
    Route::post('/bookings/{booking}/reschedule', [AdminController::class, 'rescheduleBooking'])->name('bookings.reschedule');
    Route::put('/bookings/{booking}/items', [AdminController::class, 'updateBookingItems'])->name('bookings.items');

    Route::get('/tickets', [AdminController::class, 'tickets'])->name('tickets');
    Route::get('/tickets/{ticket}', [AdminController::class, 'ticket'])->name('tickets.show');
    Route::post('/tickets/{ticket}/check-out', [TicketController::class, 'checkOut'])->name('tickets.check-out');

    Route::get('/transactions', [AdminController::class, 'transactions'])->name('transactions');
    Route::get('/transactions/{transaction}', [AdminController::class, 'transaction'])->name('transactions.show');
    Route::patch('/transactions/{transaction}/status', [AdminController::class, 'updateTransactionStatus'])->name('transactions.status');

    Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
    Route::put('/settings', [AdminController::class, 'updateSettings'])->name('settings.update');

    Route::get('/closures', [AdminController::class, 'closures'])->name('closures');
    Route::post('/closures', [AdminController::class, 'storeClosure'])->name('closures.store');
    Route::delete('/closures/{closure}', [AdminController::class, 'deleteClosure'])->name('closures.destroy');

    // Check-in / scan memakai controller web yang sama supaya aturan bisnis, Policy,
    // dan pesan error tidak bercabang dua (A1 + A6). Controller itu sudah
    // mengembalikan JSON untuk request ber-Accept: application/json.
    Route::post('/check-in/lookup', [CheckInController::class, 'lookup'])->name('check-in.lookup');
    Route::get('/check-in/ready', [CheckInController::class, 'ready'])->name('check-in.ready');
    Route::get('/check-in/running', [CheckInController::class, 'running'])->name('check-in.running');
    Route::post('/bookings/{booking}/check-in', [CheckInController::class, 'checkIn'])->name('bookings.check-in');
    Route::post('/bookings/{booking}/allow-scan', [CheckInController::class, 'allowScan'])->name('bookings.allow-scan');
    Route::post('/bookings/{booking}/revoke-scan', [CheckInController::class, 'revokeScan'])->name('bookings.revoke-scan');
});
