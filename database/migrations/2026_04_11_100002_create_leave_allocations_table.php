<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_allocations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('composite_key')->nullable()->unique();
            $table->string('employee_id')->index();
            $table->decimal('days', 10, 2);
            $table->unsignedTinyInteger('month');
            $table->unsignedSmallInteger('year');
            $table->text('reason')->nullable();
            $table->timestamp('assigned_on');
            $table->string('type', 32);
            $table->timestamps();

            $table->unique(['employee_id', 'month', 'year', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_allocations');
    }
};
