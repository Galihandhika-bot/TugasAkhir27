<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('room_categories', function (Blueprint $table): void {
            $table->unsignedInteger('price_per_hour')->default(0)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('room_categories', function (Blueprint $table): void {
            $table->dropColumn('price_per_hour');
        });
    }
};