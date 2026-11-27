<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('room_categories', function (Blueprint $table): void {
            $table->unsignedTinyInteger('tv_size_inch')->nullable()->after('is_active');
            $table->unsignedTinyInteger('playstation_count')->nullable()->after('tv_size_inch');
            $table->unsignedTinyInteger('controller_count')->nullable()->after('playstation_count');
            $table->string('seat_type')->nullable()->after('controller_count');
            $table->text('description')->nullable()->after('seat_type');
            $table->enum('privacy_type', ['shared', 'private'])->default('shared')->after('description');
            $table->text('additional_facilities')->nullable()->after('privacy_type');
        });
    }

    public function down(): void
    {
        Schema::table('room_categories', function (Blueprint $table): void {
            $table->dropColumn([
                'tv_size_inch',
                'playstation_count',
                'controller_count',
                'seat_type',
                'description',
                'privacy_type',
                'additional_facilities',
            ]);
        });
    }
};