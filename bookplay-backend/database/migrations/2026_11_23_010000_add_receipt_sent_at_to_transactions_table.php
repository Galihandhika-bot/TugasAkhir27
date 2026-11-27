<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('transactions', 'receipt_sent_at')) {
            Schema::table('transactions', function (Blueprint $table): void {
                $table->timestamp('receipt_sent_at')->nullable()->after('paid_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('transactions', 'receipt_sent_at')) {
            Schema::table('transactions', function (Blueprint $table): void {
                $table->dropColumn('receipt_sent_at');
            });
        }
    }
};