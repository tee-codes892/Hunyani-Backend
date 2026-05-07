<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            $table->string('hod_approval', 20)->nullable()->after('status');
            $table->string('hr_approval', 20)->nullable()->after('hod_approval');

            $table->string('hod_acted_by')->nullable()->after('hr_approval');
            $table->timestamp('hod_acted_at')->nullable()->after('hod_acted_by');

            $table->string('hr_acted_by')->nullable()->after('hod_acted_at');
            $table->timestamp('hr_acted_at')->nullable()->after('hr_acted_by');

            $table->index(['status', 'created_at']);
        });

        // Map legacy statuses into the new workflow statuses.
        DB::table('leave_requests')
            ->where('status', 'Pending')
            ->update(['status' => 'pending_hod']);

        DB::table('leave_requests')
            ->where('status', 'Approved')
            ->update(['status' => 'approved', 'hr_approval' => 'approved']);

        DB::table('leave_requests')
            ->where('status', 'Rejected')
            ->update(['status' => 'rejected_by_hr', 'hr_approval' => 'rejected']);
    }

    public function down(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            $table->dropIndex(['leave_requests_status_created_at_index']);
            $table->dropColumn([
                'hod_approval',
                'hr_approval',
                'hod_acted_by',
                'hod_acted_at',
                'hr_acted_by',
                'hr_acted_at',
            ]);
        });

        DB::table('leave_requests')
            ->where('status', 'pending_hod')
            ->update(['status' => 'Pending']);

        DB::table('leave_requests')
            ->where('status', 'approved')
            ->update(['status' => 'Approved']);

        DB::table('leave_requests')
            ->where('status', 'rejected_by_hr')
            ->update(['status' => 'Rejected']);
    }
};

