<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambah kolom 2FA (TOTP / Google Authenticator) untuk akun administrator.
 * Migration ini aditif: tidak menghapus kolom atau data administrator yang sudah ada.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'two_factor_secret')) {
                // Disimpan terenkripsi lewat cast 'encrypted' pada model User.
                $table->text('two_factor_secret')->nullable()->after('email_verified_at');
            }
            if (! Schema::hasColumn('users', 'two_factor_confirmed_at')) {
                $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_secret');
            }
            if (! Schema::hasColumn('users', 'two_factor_last_used_at')) {
                // Time-slice TOTP terakhir yang dipakai, untuk mencegah kode dipakai ulang.
                $table->unsignedBigInteger('two_factor_last_used_at')->nullable()->after('two_factor_confirmed_at');
            }
        });

        if (! Schema::hasTable('two_factor_recovery_codes')) {
            Schema::create('two_factor_recovery_codes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('code_hash');
                $table->timestamp('used_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'used_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('two_factor_recovery_codes');

        Schema::table('users', function (Blueprint $table) {
            foreach (['two_factor_last_used_at', 'two_factor_confirmed_at', 'two_factor_secret'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
