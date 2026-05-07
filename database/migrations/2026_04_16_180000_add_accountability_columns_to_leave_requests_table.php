<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            $table->uuid('submitted_by')->nullable()->after('employee_id');

            $table->uuid('hod_approved_by')->nullable()->after('hod_approval');
            $table->uuid('hod_rejected_by')->nullable()->after('hod_approved_by');
            $table->timestamp('hod_approved_at')->nullable()->after('hod_rejected_by');
            $table->timestamp('hod_rejected_at')->nullable()->after('hod_approved_at');

            $table->uuid('hr_approved_by')->nullable()->after('hr_approval');
            $table->uuid('hr_rejected_by')->nullable()->after('hr_approved_by');
            $table->timestamp('hr_approved_at')->nullable()->after('hr_rejected_by');
            $table->timestamp('hr_rejected_at')->nullable()->after('hr_approved_at');

            $table->index('submitted_by');
            $table->index('hod_approved_by');
            $table->index('hod_rejected_by');
            $table->index('hr_approved_by');
            $table->index('hr_rejected_by');
        });
    }

    public function down(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            $table->dropIndex(['submitted_by']);
            $table->dropIndex(['hod_approved_by']);
            $table->dropIndex(['hod_rejected_by']);
            $table->dropIndex(['hr_approved_by']);
            $table->dropIndex(['hr_rejected_by']);

            $table->dropColumn([
                'submitted_by',
                'hod_approved_by',
                'hod_rejected_by',
                'hod_approved_at',
                'hod_rejected_at',
                'hr_approved_by',
                'hr_rejected_by',
                'hr_approved_at',
                'hr_rejected_at',
            ]);
        });
    }
};

