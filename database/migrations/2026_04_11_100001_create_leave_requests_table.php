<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('employee_id')->index();
            $table->string('employee_name');
            $table->string('employee_email')->nullable();
            $table->string('department')->nullable();
            $table->string('position')->nullable();
            $table->string('leave_type');
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('number_of_days', 10, 2);
            $table->text('reason')->nullable();
            $table->string('contact_during_leave')->nullable();
            $table->string('covering_person')->nullable();
            $table->boolean('has_supporting_document')->default(false);
            $table->string('status')->default('Pending')->index();
            $table->timestamp('apply_date')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->string('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->decimal('leave_balance_deducted', 10, 2)->nullable();
            $table->decimal('previous_leave_balance', 10, 2)->nullable();
            $table->decimal('new_leave_balance', 10, 2)->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_requests');
    }
};
