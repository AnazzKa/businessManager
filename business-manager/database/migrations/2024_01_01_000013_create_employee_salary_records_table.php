<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_salary_records', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('employee_id');
            $table->uuid('project_id')->nullable();
            $table->date('period_start');
            $table->date('period_end');
            $table->string('salary_type');
            $table->decimal('days_worked', 5, 1)->default(0);
            $table->bigInteger('rate')->default(0);
            $table->bigInteger('gross_amount')->default(0);
            $table->bigInteger('bonus_amount')->default(0);
            $table->bigInteger('deduction_amount')->default(0);
            $table->bigInteger('net_amount')->default(0);
            $table->string('status')->default('pending');
            $table->timestamps();

            $table->foreign('employee_id')->references('id')->on('employees')->cascadeOnDelete();
            $table->foreign('project_id')->references('id')->on('projects')->nullOnDelete();
            $table->index(['employee_id', 'period_start', 'period_end'], 'emp_salary_employee_period_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_salary_records');
    }
};
