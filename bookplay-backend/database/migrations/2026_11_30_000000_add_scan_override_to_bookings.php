<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin boleh mengizinkan pemindaian tiket yang pembayarannya belum lunas
 * (mis. pelanggan bayar tunai di kasir tepat saat datang). Izin dicatat
 * beserta siapa admin yang memberikannya agar tetap bisa diaudit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            if (! Schema::hasColumn('bookings', 'scan_override_at')) {
                $table->timestamp('scan_override_at')->nullable()->after('status');
            }
            if (! Schema::hasColumn('bookings', 'scan_override_by')) {
                $table->foreignId('scan_override_by')->nullable()->after('scan_override_at')
                    ->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            if (Schema::hasColumn('bookings', 'scan_override_by')) {
                $table->dropConstrainedForeignId('scan_override_by');
            }
            if (Schema::hasColumn('bookings', 'scan_override_at')) {
                $table->dropColumn('scan_override_at');
            }
        });
    }
};
