<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Ensure existing admin accounts use the ADM role.
     * Name "Admin" alone does not grant admin access — utype must be ADM.
     */
    public function up(): void
    {
        DB::table('users')
            ->where(function ($query) {
                $query->where('email', 'admin@example.com')
                    ->orWhere('name', 'Admin')
                    ->orWhere('name', 'Admin User');
            })
            ->update(['utype' => 'ADM']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
