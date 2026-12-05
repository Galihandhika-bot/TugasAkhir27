<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaturan aplikasi (PRD Admin §16, bagian informasi).
 *
 * Hanya menyimpan teks/informasi: nama usaha, kontak CS, dan kebijakan yang
 * ditampilkan di aplikasi pelanggan. Aturan yang mengubah uang (pajak, deposit,
 * buffer) sengaja belum ada dan menunggu keputusan bisnis.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
