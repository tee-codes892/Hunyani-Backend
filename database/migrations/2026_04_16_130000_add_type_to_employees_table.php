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
            $table->string('type', 20)->default('other')->after('role');
        });

        DB::table('employees')
            ->whereRaw('LOWER(COALESCE(employment_type, "")) = ?', ['contract'])
            ->update(['type' => 'contract']);

        DB::table('employees')
            ->whereRaw('LOWER(COALESCE(employment_type, "")) in (?, ?, ?)', ['full-time', 'permanent', 'full time'])
            ->update(['type' => 'permanent']);
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
