<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->boolean('first_login')->default(true)->after('account_exists');
        });

        DB::table('employees')
            ->where('has_changed_password', true)
            ->orWhere('role', 'hr')
            ->update(['first_login' => false]);
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn('first_login');
        });
    }
};
