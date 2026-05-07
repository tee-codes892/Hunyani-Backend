<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_contracts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('employee_id')->index();
            $table->foreign('employee_id')->references('id')->on('employees')->cascadeOnDelete();

            $table->string('contract_number')->unique();
            $table->date('from_date');
            $table->date('to_date');
            $table->string('status', 32)->default('active')->index();

            $table->date('probation_end_date')->nullable();
            $table->unsignedSmallInteger('notice_period_days')->nullable();
            $table->decimal('weekly_hours', 5, 2)->nullable();
            $table->text('contract_notes')->nullable();

            $table->timestamp('signed_at')->nullable();
            $table->timestamp('terminated_at')->nullable();

            $table->uuid('renewed_from_id')->nullable()->index();
            $table->foreign('renewed_from_id')->references('id')->on('employee_contracts')->nullOnDelete();

            $table->json('employee_snapshot');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_contracts');
    }
};
