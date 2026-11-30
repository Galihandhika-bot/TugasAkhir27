<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nullable pada tahap ini supaya data & kode lama tetap jalan.
     * Backfill (migration berikutnya) mengisi semua baris lama ke cabang Gedangan.
     */
    public function up(): void
    {
        foreach (['rooms', 'bundles', 'fnb_items', 'bookings', 'users'] as $tableName) {
            if (Schema::hasColumn($tableName, 'branch_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table): void {
                $table->foreignId('branch_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('branches')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
            });
        }

        if (!Schema::hasColumn('operating_hours', 'branch_id')) {
            Schema::table('operating_hours', function (Blueprint $table): void {
                $table->foreignId('branch_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('branches')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();

                // Satu baris per hari per cabang (sebelumnya unik global per hari).
                $table->dropUnique(['day_of_week']);
                $table->unique(['branch_id', 'day_of_week']);
            });
        }

        Schema::table('bookings', function (Blueprint $table): void {
            $table->index(['branch_id', 'booking_date', 'start_time'], 'bookings_branch_date_start_index');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropIndex('bookings_branch_date_start_index');
        });

        Schema::table('operating_hours', function (Blueprint $table): void {
            $table->dropUnique(['branch_id', 'day_of_week']);
            $table->unique('day_of_week');
        });

        foreach (['operating_hours', 'rooms', 'bundles', 'fnb_items', 'bookings', 'users'] as $tableName) {
            if (!Schema::hasColumn($tableName, 'branch_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropConstrainedForeignId('branch_id');
            });
        }
    }
};
