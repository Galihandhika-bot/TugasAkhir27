<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const GEDANGAN = 'PSB-GDG';

    private const BUDURAN = 'PSB-BDR';

    /**
     * Idempotent: aman dijalankan ulang pada database yang sudah terisi.
     * Data lama menjadi milik cabang Gedangan; katalognya disalin ke Buduran
     * supaya kedua cabang tampil dengan isi yang sama.
     */
    public function up(): void
    {
        DB::transaction(function (): void {
            $gedanganId = $this->ensureBranch(
                self::GEDANGAN,
                'PlayBook Gedangan',
            );

            $buduranId = $this->ensureBranch(
                self::BUDURAN,
                'PlayBook Buduran',
            );

            // Semua data operasional lama -> Gedangan.
            foreach (['rooms', 'bundles', 'fnb_items', 'operating_hours', 'bookings'] as $tableName) {
                DB::table($tableName)->whereNull('branch_id')->update(['branch_id' => $gedanganId]);
            }

            // Admin lama tetap admin, tetapi terikat ke Gedangan.
            DB::table('users')
                ->where('role', 'admin')
                ->whereNull('branch_id')
                ->update(['branch_id' => $gedanganId]);

            $this->cloneCatalog($gedanganId, $buduranId);
        });
    }

    public function down(): void
    {
        // Data backfill sengaja dibiarkan: rollback kolom dilakukan migration sebelumnya.
    }

    private function ensureBranch(string $code, string $name): int
    {
        $existing = DB::table('branches')->where('code', $code)->first();

        if ($existing !== null) {
            return (int) $existing->id;
        }

        return (int) DB::table('branches')->insertGetId([
            'code' => $code,
            'name' => $name,
            'is_active' => true,
            'timezone' => 'Asia/Jakarta',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function cloneCatalog(int $sourceId, int $targetId): void
    {
        if (DB::table('rooms')->where('branch_id', $targetId)->exists()) {
            return;
        }

        $fnbMap = [];

        foreach (DB::table('fnb_items')->where('branch_id', $sourceId)->orderBy('id')->get() as $item) {
            $fnbMap[$item->id] = DB::table('fnb_items')->insertGetId([
                'branch_id' => $targetId,
                'fnb_category_id' => $item->fnb_category_id,
                'name' => $item->name,
                'subcategory' => $item->subcategory,
                'price' => $item->price,
                'quantity' => $item->quantity,
                'is_available' => $item->is_available,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach (DB::table('bundles')->where('branch_id', $sourceId)->orderBy('id')->get() as $bundle) {
            $pivot = DB::table('bundle_fnb_items')->where('bundle_id', $bundle->id)->get();

            $newBundleId = DB::table('bundles')->insertGetId([
                'branch_id' => $targetId,
                'name' => $bundle->name,
                'included_description' => $bundle->included_description,
                'price' => $bundle->price,
                'room_type' => $bundle->room_type,
                'room_category_id' => $bundle->room_category_id,
                'duration_hours' => $bundle->duration_hours,
                'is_active' => $bundle->is_active,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($pivot as $row) {
                $newFnbId = $fnbMap[$row->fnb_item_id] ?? null;

                if ($newFnbId === null) {
                    continue;
                }

                DB::table('bundle_fnb_items')->insert([
                    'bundle_id' => $newBundleId,
                    'fnb_item_id' => $newFnbId,
                    'quantity' => $row->quantity,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        foreach (DB::table('rooms')->where('branch_id', $sourceId)->orderBy('id')->get() as $room) {
            DB::table('rooms')->insert([
                'branch_id' => $targetId,
                'name' => $room->name,
                'type' => $room->type,
                'room_category_id' => $room->room_category_id,
                'price_per_hour' => $room->price_per_hour,
                'quantity' => $room->quantity,
                'status' => $room->status,
                'is_closed' => $room->is_closed,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $existingDays = DB::table('operating_hours')
            ->where('branch_id', $targetId)
            ->pluck('day_of_week')
            ->all();

        foreach (DB::table('operating_hours')->where('branch_id', $sourceId)->orderBy('day_of_week')->get() as $hour) {
            if (in_array($hour->day_of_week, $existingDays, false)) {
                continue;
            }

            DB::table('operating_hours')->insert([
                'branch_id' => $targetId,
                'day_of_week' => $hour->day_of_week,
                'open_time' => $hour->open_time,
                'close_time' => $hour->close_time,
                'is_open' => $hour->is_open,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
};
