<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('room_categories')) {
            Schema::create('room_categories', function (Blueprint $table): void {
                $table->id();
                $table->string('name')->unique();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasColumn('rooms', 'room_category_id')) {
            Schema::table('rooms', function (Blueprint $table): void {
                $table->foreignId('room_category_id')->nullable()
                    ->constrained('room_categories')->cascadeOnUpdate()->nullOnDelete();
            });
        }

        if (!Schema::hasColumn('bundles', 'room_category_id')) {
            Schema::table('bundles', function (Blueprint $table): void {
                $table->foreignId('room_category_id')->nullable()
                    ->constrained('room_categories')->cascadeOnUpdate()->nullOnDelete();
            });
        }

        $types = DB::table('rooms')->whereNotNull('type')->distinct()->pluck('type')
            ->merge(DB::table('bundles')->whereNotNull('room_type')->distinct()->pluck('room_type'))
            ->map(fn ($type) => is_string($type) ? trim($type) : $type)
            ->filter(fn ($type) => is_string($type) && $type !== '')
            ->unique()
            ->values();

        $now = now();
        foreach ($types as $type) {
            DB::table('room_categories')->updateOrInsert(
                ['name' => $type],
                ['is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            );
        }

        $map = DB::table('room_categories')->pluck('id', 'name');

        DB::table('rooms')->whereNotNull('type')->orderBy('id')->eachById(function ($room) use ($map): void {
            $categoryId = $map[$room->type] ?? null;
            if ($categoryId !== null) {
                DB::table('rooms')->where('id', $room->id)->update(['room_category_id' => $categoryId]);
            }
        });

        DB::table('bundles')->whereNotNull('room_type')->orderBy('id')->eachById(function ($bundle) use ($map): void {
            $categoryId = $map[$bundle->room_type] ?? null;
            if ($categoryId !== null) {
                DB::table('bundles')->where('id', $bundle->id)->update(['room_category_id' => $categoryId]);
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('bundles', 'room_category_id')) {
            Schema::table('bundles', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('room_category_id');
            });
        }

        if (Schema::hasColumn('rooms', 'room_category_id')) {
            Schema::table('rooms', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('room_category_id');
            });
        }

        if (Schema::hasTable('room_categories')) {
            Schema::dropIfExists('room_categories');
        }
    }
};