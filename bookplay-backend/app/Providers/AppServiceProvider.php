<?php

namespace App\Providers;

use App\Models\Booking;
use App\Models\Branch;
use App\Models\Bundle;
use App\Models\FnbCategory;
use App\Models\FnbItem;
use App\Models\OperatingHour;
use App\Models\Report;
use App\Models\Room;
use App\Models\Ticket;
use App\Models\Transaction;
use App\Models\User;
use App\Policies\BookingPolicy;
use App\Policies\BranchPolicy;
use App\Policies\BundlePolicy;
use App\Policies\FnbCategoryPolicy;
use App\Policies\FnbItemPolicy;
use App\Policies\OperatingHourPolicy;
use App\Policies\ReportPolicy;
use App\Policies\RoomPolicy;
use App\Policies\TicketPolicy;
use App\Policies\TransactionPolicy;
use App\Policies\UserPolicy;
use App\Support\BranchContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(BranchContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Room::class, RoomPolicy::class);
        Gate::policy(FnbCategory::class, FnbCategoryPolicy::class);
        Gate::policy(FnbItem::class, FnbItemPolicy::class);
        Gate::policy(Bundle::class, BundlePolicy::class);
        Gate::policy(OperatingHour::class, OperatingHourPolicy::class);
        Gate::policy(Booking::class, BookingPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Report::class, ReportPolicy::class);
        Gate::policy(Transaction::class, TransactionPolicy::class);
        Gate::policy(Ticket::class, TicketPolicy::class);
        Gate::policy(ActivityLog::class, ActivityLogPolicy::class);
        Gate::policy(Branch::class, BranchPolicy::class);

        RateLimiter::for('otp-send', function (Request $request) {
            $email = mb_strtolower((string) $request->input('email'));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('otp-verify', function (Request $request) {
            $email = mb_strtolower((string) $request->input('email'));

            return Limit::perMinute(10)->by($email.'|'.$request->ip());
        });

        // Login admin dan verifikasi Google Authenticator dibatasi per email + IP.
        RateLimiter::for('admin-login', function (Request $request) {
            $email = mb_strtolower((string) $request->input('email'));

            return Limit::perMinute(8)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('admin-2fa', function (Request $request) {
            $email = mb_strtolower((string) $request->input('email'));
            // Web memakai sesi; API mobile tidak punya sesi, jadi jatuh ke IP.
            $key = $email !== ''
                ? $email
                : ($request->hasSession() ? (string) $request->session()->getId() : (string) $request->ip());

            return Limit::perMinute(10)->by($key.'|'.$request->ip());
        });
    }
}
