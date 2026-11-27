<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('transactions')) {
            return;
        }

        Schema::table('transactions', function (Blueprint $table): void {
            if (!Schema::hasColumn('transactions', 'midtrans_transaction_id')) {
                $table->string('midtrans_transaction_id')->nullable()->after('paid_at');
            }
            if (!Schema::hasColumn('transactions', 'midtrans_order_id')) {
                $table->string('midtrans_order_id')->nullable()->after('midtrans_transaction_id');
            }
            if (!Schema::hasColumn('transactions', 'snap_token')) {
                $table->text('snap_token')->nullable()->after('midtrans_order_id');
            }
            if (!Schema::hasColumn('transactions', 'midtrans_redirect_url')) {
                $table->text('midtrans_redirect_url')->nullable()->after('snap_token');
            }
            if (!Schema::hasColumn('transactions', 'raw_notification')) {
                $table->json('raw_notification')->nullable()->after('midtrans_redirect_url');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('transactions')) {
            return;
        }

        Schema::table('transactions', function (Blueprint $table): void {
            $columns = array_filter([
                Schema::hasColumn('transactions', 'midtrans_transaction_id') ? 'midtrans_transaction_id' : null,
                Schema::hasColumn('transactions', 'midtrans_order_id') ? 'midtrans_order_id' : null,
                Schema::hasColumn('transactions', 'snap_token') ? 'snap_token' : null,
                Schema::hasColumn('transactions', 'midtrans_redirect_url') ? 'midtrans_redirect_url' : null,
                Schema::hasColumn('transactions', 'raw_notification') ? 'raw_notification' : null,
            ]);

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
