<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('rooms')) {
        Schema::create('rooms', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('type');
            $table->unsignedInteger('price_per_hour');
            $table->string('status')->default('Available')->index();
            $table->boolean('is_closed')->default(false);
            $table->timestamps();
        });
        }

        if (!Schema::hasTable('fnb_categories')) {
        Schema::create('fnb_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        }

        if (!Schema::hasTable('fnb_items')) {
        Schema::create('fnb_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('fnb_category_id')->constrained('fnb_categories')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('name');
            $table->unsignedInteger('price');
            $table->boolean('is_available')->default(true);
            $table->timestamps();
        });
        }

        if (!Schema::hasTable('bundles')) {
        Schema::create('bundles', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->text('included_description');
            $table->unsignedInteger('price');
            $table->string('room_type');
            $table->unsignedTinyInteger('duration_hours');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        }

        if (!Schema::hasTable('operating_hours')) {
        Schema::create('operating_hours', function (Blueprint $table): void {
            $table->id();
            $table->unsignedTinyInteger('day_of_week')->unique();
            $table->time('open_time')->nullable();
            $table->time('close_time')->nullable();
            $table->boolean('is_open')->default(true);
            $table->timestamps();
        });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('operating_hours');
        Schema::dropIfExists('bundles');
        Schema::dropIfExists('fnb_items');
        Schema::dropIfExists('fnb_categories');
        Schema::dropIfExists('rooms');
    }
};
