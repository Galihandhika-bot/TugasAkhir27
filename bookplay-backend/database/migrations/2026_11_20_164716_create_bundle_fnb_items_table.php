<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bundle_fnb_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bundle_id')->constrained('bundles')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('fnb_item_id')->constrained('fnb_items')->cascadeOnUpdate()->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->timestamps();

            $table->unique(['bundle_id', 'fnb_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bundle_fnb_items');
    }
};