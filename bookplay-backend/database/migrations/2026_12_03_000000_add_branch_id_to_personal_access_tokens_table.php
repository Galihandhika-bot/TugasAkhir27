<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Token admin mobile perlu membawa cabang aktifnya.
 *
 * Nilai 0 berarti super admin sedang melihat gabungan semua cabang
 * (selaras dengan `admin_active_branch_id` = 0 di sesi web).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personal_access_tokens', function (Blueprint $table) {
            $table->unsignedBigInteger('branch_id')->nullable()->after('abilities')->index();
        });
    }

    public function down(): void
    {
        Schema::table('personal_access_tokens', function (Blueprint $table) {
            $table->dropColumn('branch_id');
        });
    }
};
