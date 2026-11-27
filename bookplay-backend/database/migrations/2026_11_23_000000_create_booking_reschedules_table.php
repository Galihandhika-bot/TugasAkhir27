<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('booking_reschedules')) {
            Schema::create('booking_reschedules', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
                $table->date('old_booking_date');
                $table->time('old_start_time');
                $table->time('old_end_time');
                $table->date('new_booking_date');
                $table->time('new_start_time');
                $table->time('new_end_time');
                $table->foreignId('created_by')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_reschedules');
    }
};