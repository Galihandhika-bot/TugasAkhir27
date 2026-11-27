<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tickets')) {
            return;
        }

        Schema::table('tickets', function (Blueprint $table): void {
            if (!Schema::hasColumn('tickets', 'ticket_code')) {
                $table->string('ticket_code')->unique()->nullable()->after('id');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('tickets')) {
            return;
        }

        Schema::table('tickets', function (Blueprint $table): void {
            if (Schema::hasColumn('tickets', 'ticket_code')) {
                $table->dropUnique(['ticket_code']);
                $table->dropColumn(['ticket_code']);
            }
        });
    }
};
