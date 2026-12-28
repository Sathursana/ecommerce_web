<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Ensure only admin@example.com has the ADM role.
     */
    public function up(): void
    {
        DB::table('users')
            ->where('email', 'admin@example.com')
            ->update(['utype' => 'ADM']);

        DB::table('users')
            ->where('email', '!=', 'admin@example.com')
            ->where('utype', 'ADM')
            ->update(['utype' => 'USR']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
