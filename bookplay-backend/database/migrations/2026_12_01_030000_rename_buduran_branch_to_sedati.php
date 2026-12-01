<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Cabang "PlayBook Buduran" berganti nama menjadi "PlayBook Sedati".
     * Kode cabang (PSB-BDR) sengaja tetap agar relasi dan integrasi tidak berubah.
     */
    public function up(): void
    {
        DB::table('branches')
            ->where('name', 'like', '%Buduran%')
            ->update(['name' => DB::raw("REPLACE(name, 'Buduran', 'Sedati')")]);
    }

    public function down(): void
    {
        DB::table('branches')
            ->where('name', 'like', '%Sedati%')
            ->update(['name' => DB::raw("REPLACE(name, 'Sedati', 'Buduran')")]);
    }
};
