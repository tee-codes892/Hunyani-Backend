<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->nullable()->index();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();

            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->index();
            $table->string('phone');
            $table->date('date_of_birth')->nullable();
            $table->string('gender')->nullable();
            $table->string('marital_status')->nullable();
            $table->string('nationality')->nullable();
            $table->string('id_number')->nullable();

            $table->string('employee_id')->unique();
            $table->string('department');
            $table->string('position');
            $table->date('start_date')->nullable();
            $table->string('employment_status')->nullable();
            $table->string('employment_type')->nullable();
            $table->string('reporting_manager')->nullable();
            $table->string('work_location')->nullable();
            $table->string('gross_salary')->nullable();
            $table->string('grade')->nullable();

            $table->text('home_address')->nullable();
            $table->string('address')->nullable();
            $table->string('town')->nullable();
            $table->string('city')->nullable();
            $table->string('country')->nullable();

            $table->string('emergency_contact')->nullable();
            $table->string('emergency_relationship')->nullable();
            $table->string('emergency_phone')->nullable();

            $table->json('education_qualifications')->nullable();
            $table->string('highest_education')->nullable();
            $table->string('institution')->nullable();
            $table->string('graduation_year')->nullable();

            $table->string('bank_name')->nullable();
            $table->string('account_number')->nullable();
            $table->string('bank_branch')->nullable();
            $table->text('skills')->nullable();
            $table->text('notes')->nullable();

            $table->string('role')->default('employee')->index();

            $table->boolean('has_account')->default(false);
            $table->timestamp('account_created_at')->nullable();
            $table->boolean('has_changed_password')->default(false);
            $table->boolean('needs_password_reset')->default(false);
            $table->boolean('account_exists')->default(false);
            $table->timestamp('last_login_at')->nullable();
            $table->boolean('password_set')->default(false);
            $table->timestamp('password_set_at')->nullable();
            $table->timestamp('password_changed_at')->nullable();

            $table->decimal('leave_balance', 10, 2)->default(0);
            $table->timestamp('last_leave_update')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
