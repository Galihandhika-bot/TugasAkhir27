<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // The current Laravel migration 0001_01_01_000000_create_users_table
        // owns the users table. This legacy migration remains recorded for
        // existing installations but must not declare the table again.
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The users table is owned by the current Laravel migration.
    }
};
