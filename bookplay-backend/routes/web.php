<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminNewPasswordController;
use App\Http\Controllers\Admin\AdminPasswordResetLinkController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\BranchController;
use App\Http\Controllers\Admin\BundleController;
use App\Http\Controllers\Admin\CheckInController;
use App\Http\Controllers\Admin\ClosureController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FnbCategoryController;
use App\Http\Controllers\Admin\FnbItemController;
use App\Http\Controllers\Admin\OperatingHourController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoomCategoryController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\RoomFacilityController;
use App\Http\Controllers\Admin\RoomPhotoController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\TicketController;
use App\Http\Controllers\Admin\TransactionController;
use App\Http\Controllers\Admin\WalkInBookingController;
use App\Http\Controllers\Admin\UserController;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Midtrans Snap finish redirect. Keeps the phone on a reachable page and hands the
// result back to the Android app through the ukomp:// deep link.
Route::get('/payment/finish', function (Request $request) {
    $orderId = (string) $request->query('order_id', '');

    // Hanya untuk menampilkan data booking di halaman hasil; tidak mengubah alur pembayaran.
    $transaction = $orderId !== ''
        ? Transaction::query()
            ->with(['booking.room'])
            ->where('midtrans_order_id', $orderId)
            ->first()
        : null;

    return view('payment.finish', [
        'orderId' => $orderId,
        'statusCode' => (string) $request->query('status_code', ''),
        'transactionStatus' => strtolower((string) $request->query('transaction_status', '')),
        'transaction' => $transaction,
        'query' => $request->getQueryString(),
    ]);
})->name('payment.finish');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AdminAuthController::class, 'create'])->name('login');
        Route::post('/login', [AdminAuthController::class, 'store'])
            ->middleware('throttle:admin-login')
            ->name('login.store');

        Route::get('/register', [AdminAuthController::class, 'showRegister'])->name('register');
        Route::post('/register', [AdminAuthController::class, 'register'])
            ->middleware('throttle:6,1')
            ->name('register.store');

        // Langkah 2 autentikasi: kode Google Authenticator (TOTP) atau kode pemulihan.
        Route::get('/two-factor', [AdminAuthController::class, 'showChallenge'])->name('two-factor.show');
        Route::post('/two-factor', [AdminAuthController::class, 'verifyChallenge'])
            ->middleware('throttle:admin-2fa')
            ->name('two-factor.verify');
        Route::post('/two-factor/recovery', [AdminAuthController::class, 'verifyRecovery'])
            ->middleware('throttle:admin-2fa')
            ->name('two-factor.recovery');

        // Aktivasi Google Authenticator (wajib untuk admin lama yang belum punya TOTP).
        Route::get('/two-factor/setup', [AdminAuthController::class, 'showSetup'])->name('two-factor.setup');
        Route::post('/two-factor/setup', [AdminAuthController::class, 'confirmSetup'])
            ->middleware('throttle:admin-2fa')
            ->name('two-factor.confirm');
        Route::post('/two-factor/cancel', [AdminAuthController::class, 'cancel'])->name('two-factor.cancel');

        Route::get('/forgot-password', [AdminPasswordResetLinkController::class, 'create'])->name('password.request');
        Route::post('/forgot-password', [AdminPasswordResetLinkController::class, 'store'])
            ->middleware('throttle:6,1')
            ->name('password.email');
        Route::get('/reset-password/{token}', [AdminNewPasswordController::class, 'create'])->name('password.reset');
        Route::post('/reset-password', [AdminNewPasswordController::class, 'store'])
            ->middleware('throttle:6,1')
            ->name('password.store');
    });

    // Kode pemulihan hanya ditampilkan sekali tepat setelah aktivasi 2FA.
    Route::middleware(['auth', 'admin'])->group(function () {
        Route::get('/two-factor/recovery-codes', [AdminAuthController::class, 'showRecoveryCodes'])
            ->name('two-factor.recovery-codes');
        Route::post('/two-factor/recovery-codes', [AdminAuthController::class, 'dismissRecoveryCodes'])
            ->name('two-factor.recovery-codes.done');
    });

    Route::middleware(['auth', 'admin', 'branch.scope', 'admin.2fa'])->group(function () {
        Route::post('/logout', [AdminAuthController::class, 'destroy'])->name('logout');
        Route::post('/branch/switch', [BranchController::class, 'switch'])->name('branch.switch');
        Route::get('/branches', [BranchController::class, 'index'])->name('branches.index');
        Route::get('/branches/create', [BranchController::class, 'create'])->name('branches.create');
        Route::post('/branches', [BranchController::class, 'store'])->name('branches.store');
        Route::get('/branches/{branch}/edit', [BranchController::class, 'edit'])->name('branches.edit');
        Route::post('/branches/{branch}/test-email', [BranchController::class, 'testEmail'])->name('branches.test-email');
        Route::put('/branches/{branch}', [BranchController::class, 'update'])->name('branches.update');
        Route::delete('/branches/{branch}', [BranchController::class, 'destroy'])->name('branches.destroy');
        Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
        Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
        Route::patch('/staff/{user}', [StaffController::class, 'update'])->name('staff.update');
        Route::post('/staff/{user}/reset-two-factor', [StaffController::class, 'resetTwoFactor'])
            ->name('staff.reset-two-factor');
        Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::get('/closures', [ClosureController::class, 'index'])->name('closures.index');
        Route::post('/closures', [ClosureController::class, 'store'])->name('closures.store');
        Route::delete('/closures/{closure}', [ClosureController::class, 'destroy'])->name('closures.destroy');
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::get('/dashboard', DashboardController::class)->name('dashboard.view');
        Route::resource('rooms', RoomController::class)->except(['show']);
        Route::post('rooms/{room}/photos', [RoomPhotoController::class, 'store'])->name('rooms.photos.store');
        Route::post('rooms/{room}/photos/{photo}/cover', [RoomPhotoController::class, 'cover'])->name('rooms.photos.cover');
        Route::post('rooms/{room}/photos/{photo}/move', [RoomPhotoController::class, 'move'])->name('rooms.photos.move');
        Route::delete('rooms/{room}/photos/{photo}', [RoomPhotoController::class, 'destroy'])->name('rooms.photos.destroy');
        Route::resource('room-categories', RoomCategoryController::class)->names('room-categories');
        Route::resource('room-categories.facilities', RoomFacilityController::class)
            ->names('room-facilities')
            ->parameters(['room-categories' => 'roomCategory', 'facilities' => 'roomFacility'])
            ->except(['show']);
        Route::post('room-categories/{roomCategory}/facilities/reorder', [RoomFacilityController::class, 'reorder'])
            ->name('room-facilities.reorder');
        Route::resource('fnb/categories', FnbCategoryController::class)->except(['show'])->names('fnb.categories');
        Route::resource('fnb/items', FnbItemController::class)->except(['show'])->names('fnb.items');
        Route::resource('bundles', BundleController::class)->except(['show']);
        Route::get('/operating-hours', [OperatingHourController::class, 'index'])->name('operating-hours.index');
        Route::post('/operating-hours', [OperatingHourController::class, 'store'])->name('operating-hours.store');
        Route::patch('/operating-hours/{operatingHour}', [OperatingHourController::class, 'update'])->name('operating-hours.update');
        Route::delete('/operating-hours/{operatingHour}', [OperatingHourController::class, 'destroy'])->name('operating-hours.destroy');
        Route::get('/check-in', [CheckInController::class, 'index'])->name('check-in.index');
        Route::post('/check-in/lookup', [CheckInController::class, 'lookup'])->name('check-in.lookup');
        Route::post('/bookings/{booking}/check-in', [CheckInController::class, 'checkIn'])->name('bookings.check-in');
        Route::post('/bookings/{booking}/allow-scan', [CheckInController::class, 'allowScan'])->name('bookings.allow-scan');
        Route::post('/bookings/{booking}/revoke-scan', [CheckInController::class, 'revokeScan'])->name('bookings.revoke-scan');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
        Route::get('/reports/export-csv', [ReportController::class, 'exportCsv'])->name('reports.export-csv');
        Route::get('/reports/export-pdf', [ReportController::class, 'exportPdf'])->name('reports.export-pdf');
        Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
        Route::get('/transactions/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');
        Route::patch('/transactions/{transaction}/status', [TransactionController::class, 'updateStatus'])->name('transactions.status');
        Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
        Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
        Route::post('/tickets/{ticket}/check-out', [TicketController::class, 'checkOut'])->name('tickets.check-out');
        Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
        // Rute walk-in harus di atas /bookings/{booking} agar tidak tertangkap wildcard.
        Route::get('/bookings/walk-in', [WalkInBookingController::class, 'create'])->name('bookings.walk-in.create');
        Route::post('/bookings/walk-in', [WalkInBookingController::class, 'store'])->name('bookings.walk-in.store');
        Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
        Route::patch('/bookings/{booking}/status', [BookingController::class, 'updateStatus'])->name('bookings.status');
        Route::patch('/bookings/{booking}/payment', [BookingController::class, 'updatePayment'])->name('bookings.payment');
        Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
        Route::post('/bookings/{booking}/resend-receipt', [BookingController::class, 'resendReceipt'])->name('bookings.resend-receipt');
        Route::post('/bookings/{booking}/reschedule', [BookingController::class, 'reschedule'])->name('bookings.reschedule');
        Route::put('/bookings/{booking}/items', [BookingController::class, 'updateItems'])->name('bookings.items');
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::patch('/users/{user}/role', [UserController::class, 'updateRole'])->name('users.role');
        Route::patch('/users/{user}/status', [UserController::class, 'updateStatus'])->name('users.status');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });
});
