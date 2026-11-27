<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table): void {
            $table->unsignedInteger('quantity')->default(1)->after('price_per_hour');
        });

        Schema::table('fnb_items', function (Blueprint $table): void {
            $table->unsignedInteger('quantity')->default(0)->after('price');
        });
    }

    public function down(): void
    {
        Schema::table('rooms', function (Blueprint $table): void {
            $table->dropColumn('quantity');
        });

        Schema::table('fnb_items', function (Blueprint $table): void {
            $table->dropColumn('quantity');
        });
    }
};